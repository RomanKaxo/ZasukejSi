<?php

namespace App\Http\Controllers\Auth;

use App\Models\ProfileView;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Show the user account dashboard.
     */
    public function index()
    {
        $user = Auth::user();
        $user->loadMissing(['profile' => fn ($query) => $query
            ->withCount('ratings')->withAvg('ratings', 'percentage'), 'roles', 'permissions']);
        $profile = $user->profile;
        $profile?->setRelation('user', $user);
        $ratingCount = $profile?->getTotalRatings() ?? 0;
        $stats = [
            'views' => $profile ? ProfileView::getTotalStats($profile->id) : 0,
            'rating' => $ratingCount > 0 ? $profile->getAverageRating().'/5' : '—',
            'reviews' => $ratingCount,
        ];

        return view('account.dashboard', compact('user', 'stats'));
    }

    /**
     * Show the user profile edit form.
     */
    public function edit()
    {
        $user = Auth::user();
        $user->load('profile');

        return view('account.profile.edit', compact('user'));
    }

    /**
     * Update the user's profile information.
     */
    public function update(Request $request)
    {
        $user = Auth::user();

        $emailChanged = $request->input('email') !== $user->email;
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:20', 'unique:users,phone,'.$user->id],
        ];
        if ($emailChanged) {
            $rules['email_change_password'] = ['required', 'current_password'];
        }
        // An account created outside registration (admin, import) has no
        // gender, so it can reach neither the listing nor membership and the
        // plans page sends it here. It may pick one exactly once; after that
        // the field is ignored and only an administrator can change it.
        $canSetGender = $user->gender === null;
        if ($canSetGender) {
            $rules['gender'] = ['nullable', 'in:male,female'];
        }
        $request->validate($rules);

        $user->fill($request->only(['name', 'email', 'phone']));
        if ($canSetGender && $request->filled('gender')) {
            $user->gender = $request->input('gender');
        }

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();

            return redirect()->route('verification.notice')->with('status', 'verification-link-sent');
        }

        return redirect()->route('account.edit')->with('status', 'profile-updated');
    }

    /**
     * Show the password change form.
     */
    public function showPasswordForm()
    {
        return view('account.password.edit');
    }

    /**
     * Update the user's password.
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($request->password),
        ]);

        return redirect()->route('account.dashboard')->with('status', 'password-updated');
    }

    /**
     * Show photos management page.
     */
    public function showPhotos()
    {
        return view('account.photos');
    }

    /**
     * Show services management page.
     */
    public function showServices()
    {
        return view('account.services');
    }

    /**
     * Show statistics page.
     */
    public function showStatistics()
    {
        return view('account.statistics');
    }

    /**
     * Show reviews page — the ratings this provider's profile has received.
     *
     * Ratings are stored 1-5; the member-facing UI collects them as 100/70/30
     * and maps those to 5/4/2 (see MemberRatings::rateProfile). The page shows
     * the stored star value so both sides agree on the number.
     */
    public function showReviews()
    {
        $profile = auth()->user()->profile;

        $ratings = $profile
            ? $profile->ratings()
                ->with('user:id,name')
                ->latest()
                ->paginate(20)
            : null;

        return view('account.reviews', [
            'profile' => $profile,
            'ratings' => $ratings,
            'averageRating' => $profile && $profile->getTotalRatings() > 0
                ? $profile->getAverageRating()
                : null,
            'averagePercentage' => $profile && $profile->getTotalRatings() > 0
                ? $profile->getAveragePercentage()
                : null,
            'totalRatings' => $profile ? $profile->getTotalRatings() : 0,
        ]);
    }

    /**
     * Delete user account.
     */
    public function destroy(Request $request)
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        // The `profiles` row cascades on delete at the DB level, but that
        // bypasses Eloquent model events entirely — Spatie MediaLibrary only
        // cleans up its files/DB rows via the model's `deleted` event (and
        // only on a *force* delete, since Profile uses SoftDeletes), so we
        // must force-delete the profile explicitly or uploaded photos/videos
        // are left orphaned on disk.
        if ($user->profile) {
            $user->profile->forceDelete();
        }

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
