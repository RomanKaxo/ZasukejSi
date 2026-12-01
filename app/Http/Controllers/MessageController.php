<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Notification;
use App\Models\User;
use App\Support\MessagingRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MessageController extends Controller
{
    public function inbox()
    {
        $userId = Auth::id();

        // Get all conversations (unique users we've messaged with).
        // The user id is bound as a parameter rather than interpolated into the
        // raw expression.
        //
        // `MAX(id)` is the latest message of each conversation — ids are
        // monotonic, so this avoids loading the whole thread just to show a
        // preview. The inbox used to show no text at all.
        $conversations = DB::table('messages')
            ->select(
                DB::raw('CASE WHEN from_user_id = ? THEN to_user_id ELSE from_user_id END as other_user_id'),
                DB::raw('MAX(created_at) as last_message_at'),
                DB::raw('MAX(id) as last_message_id'),
                DB::raw('SUM(CASE WHEN to_user_id = ? AND read_at IS NULL THEN 1 ELSE 0 END) as unread_count')
            )
            ->addBinding([$userId, $userId], 'select')
            ->where(function ($query) use ($userId) {
                $query->where('from_user_id', $userId)
                    ->orWhere('to_user_id', $userId);
            })
            ->whereNull('deleted_at')
            ->groupBy('other_user_id')
            ->orderBy('last_message_at', 'desc')
            ->get();

        // The profile comes along for the avatar; without it the list drew a
        // coloured circle with an initial for people who have a photo.
        $users = User::with('profile')
            ->whereIn('id', $conversations->pluck('other_user_id'))
            ->get()
            ->keyBy('id');

        $lastMessages = Message::whereIn('id', $conversations->pluck('last_message_id'))
            ->get()
            ->keyBy('id');

        return view('messages.index', compact('conversations', 'users', 'lastMessages'));
    }

    public function show(User $user)
    {
        // `id` breaks the tie: two messages written in the same second used to
        // come back in whatever order the database felt like, so a reply could
        // appear above the message it answered.
        $messages = Message::betweenUsers(Auth::id(), $user->id)
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        // Mark messages as read
        Message::where('to_user_id', Auth::id())
            ->where('from_user_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $user->loadMissing('profile');

        $refusal = MessagingRules::refusal(Auth::user(), $user);
        $hasBlocked = MessagingRules::hasBlocked(Auth::user(), $user);

        return view('messages.show', compact('user', 'messages', 'refusal', 'hasBlocked'));
    }

    /** Zablokovat odesílatele: už vám nenapíše a vy jemu taky ne. */
    public function block(User $user)
    {
        abort_if($user->id === Auth::id(), 422);

        MessagingRules::block(Auth::user(), $user);

        return back()->with('success', __('front.messages.blocked'));
    }

    public function unblock(User $user)
    {
        MessagingRules::unblock(Auth::user(), $user);

        return back()->with('success', __('front.messages.unblocked'));
    }

    public function store(Request $request, User $user)
    {
        $request->validate([
            'message' => 'required|string|max:5000',
        ]);

        // Kdo komu smí psát (sám sobě ne, člen ↔ poskytovatelka, blokování,
        // administrátorovi jen odpovědět) – audit 1. 12. 2026, M6.
        if ($refusal = MessagingRules::refusal(Auth::user(), $user)) {
            return back()->withErrors(['message' => __($refusal)]);
        }

        Message::create([
            'from_user_id' => Auth::id(),
            'to_user_id' => $user->id,
            'message' => $request->message,
        ]);

        // Let the recipient know, consistent with ratings/favorites behaviour.
        Notification::createTranslatedForUser(
            $user->id,
            'notifications.message.received_title',
            'notifications.message.received_message',
            ['name' => Auth::user()->name],
            'info'
        );

        return back()->with('success', __('front.messages.message_sent'));
    }
}
