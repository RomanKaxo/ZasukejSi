<?php

use App\Http\Controllers\Auth\AccountController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\ProfileController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/storage/{media}/{filename}', [MediaController::class, 'show'])
    ->whereNumber('media')
    ->name('media.storage');
Route::get('/media/{media}/{filename}', [MediaController::class, 'show'])->name('media.show');
Route::get('/', [ProfileController::class, 'index'])->name('profiles.index');
// SEO (audit 1. 12. 2026, Z4): generované pro aktuální doménu.
Route::get('/robots.txt', [\App\Http\Controllers\SeoController::class, 'robots'])->name('seo.robots');
Route::get('/sitemap.xml', [\App\Http\Controllers\SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/profiles/{id}', [ProfileController::class, 'show'])->name('profiles.show');
Route::get('/countries', function () {
    $girlsCount = \App\Models\User::where('gender', 'female')->count();
    $gentsCount = \App\Models\User::where('gender', 'male')->count();

    // English search results are the English homepage with the country or
    // town picked in its sidebar (Figma "vybraná země", "vybrané město v zemi").
    if (app()->getLocale() === 'en') {
        return view('profiles.index', compact('girlsCount', 'gentsCount'));
    }

    return view('countries.index', compact('girlsCount', 'gentsCount'));
})->name('countries.index');

// API routes for AJAX/Alpine.js
Route::prefix('api')->middleware('throttle:60,1')->group(function () {
    Route::get('/profiles', [ProfileController::class, 'api'])->name('api.profiles');
});

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:6,1');
    Route::get('/forgot-password', function () {
        return view('auth.forgot-password');
    })->name('password.request');
    Route::post('/forgot-password', function (Request $request) {
        $request->validate(['email' => 'required|email']);
        \Illuminate\Support\Facades\Password::sendResetLink($request->only('email'));

        // Neutrální odpověď: neprozradí, zda e-mail patří k účtu (audit M5).
        return back()->with(['status' => __(\Illuminate\Support\Facades\Password::RESET_LINK_SENT)]);
    })->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', function (string $token) {
        return view('auth.reset-password', ['token' => $token]);
    })->name('password.reset');
    Route::post('/reset-password', function (Request $request) {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::defaults()],
        ]);
        $status = \Illuminate\Support\Facades\Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => \Illuminate\Support\Facades\Hash::make($password)
                ])->setRememberToken(Str::random(60));
                $user->save();
                event(new \Illuminate\Auth\Events\PasswordReset($user));
            }
        );
        return $status === \Illuminate\Support\Facades\Password::PASSWORD_RESET
                    ? redirect()->route('login')->with('status', __($status))
                    : back()->withErrors(['email' => [__($status)]]);
    })->middleware('throttle:6,1')->name('password.update');
});

// Email Verification
Route::middleware('auth')->group(function () {
    Route::get('/email/verify', function () {
        return view('auth.verify-email');
    })->name('verification.notice');
    Route::post('/email/verification-notification', function (Request $request) {
        $request->user()->sendEmailVerificationNotification();
        return back()->with('status', 'verification-link-sent');
    })->middleware('throttle:6,1')->name('verification.send');
});
Route::get('/email/verify/{id}/{hash}', function (Request $request) {
    $user = User::findOrFail($request->id);
    if (! hash_equals((string) $request->hash, sha1($user->getEmailForVerification()))) {
        abort(403, 'Invalid verification link.');
    }
    if ($user->hasVerifiedEmail()) {
        return redirect()->route('login')->with('status', 'email-already-verified');
    }
    if ($user->markEmailAsVerified()) {
        event(new \Illuminate\Auth\Events\Verified($user));
    }
    return redirect()->route('login')->with('status', 'email-verified');
})->middleware('signed')->name('verification.verify');

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// Notifications
Route::middleware(['auth', 'verified'])->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [App\Http\Controllers\NotificationController::class, 'index'])->name('index');
    Route::get('/archived', [App\Http\Controllers\NotificationController::class, 'archived'])->name('archived');
    Route::post('/{notification}/archive', [App\Http\Controllers\NotificationController::class, 'archive'])->name('archive');
    Route::delete('/{notification}', [App\Http\Controllers\NotificationController::class, 'delete'])->name('delete');
    Route::post('/{notification}/read', [App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('read');
});

// Messages
Route::middleware(['auth', 'verified'])->prefix('messages')->name('messages.')->group(function () {
    Route::get('/', [App\Http\Controllers\MessageController::class, 'inbox'])->name('index');
    Route::get('/{user}', [App\Http\Controllers\MessageController::class, 'show'])->name('show');
    // Throttled so a single account cannot be used to blast messages.
    Route::post('/{user}', [App\Http\Controllers\MessageController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('store');
    // Blokování odesílatele (audit 1. 12. 2026, M6).
    Route::post('/{user}/block', [App\Http\Controllers\MessageController::class, 'block'])->name('block');
    Route::delete('/{user}/block', [App\Http\Controllers\MessageController::class, 'unblock'])->name('unblock');
});

// Account
Route::middleware(['auth', 'verified'])->prefix('account')->name('account.')->group(function () {
    Route::get('/', function () {
        $user = auth()->user();
        if ($user->isMale() && !$user->hasRole('admin')) {
            return redirect()->route('account.member.dashboard');
        }
        return app(AccountController::class)->index();
    })->name('dashboard');
    Route::get('/profile', [AccountController::class, 'edit'])->name('edit');
    Route::patch('/profile', [AccountController::class, 'update'])->name('update');
    Route::get('/password', [AccountController::class, 'showPasswordForm'])->name('password.edit');
    Route::patch('/password', [AccountController::class, 'updatePassword'])->name('password.update');
    // Profile management belongs to female users (and admins); male members are
    // redirected to their own dashboard by the gender middleware.
    Route::middleware(['gender:female', 'profile.exists'])->group(function () {
        Route::get('/photos', [AccountController::class, 'showPhotos'])->name('photos');
        Route::get('/services', [AccountController::class, 'showServices'])->name('services');
        Route::get('/statistics', [AccountController::class, 'showStatistics'])->name('statistics');
        Route::get('/reviews', [AccountController::class, 'showReviews'])->name('reviews');

        Route::prefix('subscription')->name('subscription.')->group(function () {
            Route::get('/', [\App\Http\Controllers\SubscriptionCheckoutController::class, 'index'])->name('index');
            Route::post('/{subscriptionType}/checkout', [\App\Http\Controllers\SubscriptionCheckoutController::class, 'checkout'])->name('checkout');
            Route::get('/success', [\App\Http\Controllers\SubscriptionCheckoutController::class, 'success'])->name('success');
            Route::get('/cancel', [\App\Http\Controllers\SubscriptionCheckoutController::class, 'cancel'])->name('cancel');
        });
    });
    Route::delete('/profile', [AccountController::class, 'destroy'])->name('destroy');
});

// Příloha nahlášení – jen pro administrátory (audit 1. 12. 2026, M4).
Route::get('/admin-files/report-screenshots/{report}', function (\App\Models\ProfileReport $report) {
    abort_unless($report->screenshot_path, 404);

    foreach (['local', 'public'] as $disk) {
        if (\Illuminate\Support\Facades\Storage::disk($disk)->exists($report->screenshot_path)) {
            return \Illuminate\Support\Facades\Storage::disk($disk)->response($report->screenshot_path, null, [
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }
    }

    abort(404);
})->middleware(['auth', 'admin'])->name('admin.report-screenshot');

// Stripe webhook (excluded from CSRF verification in bootstrap/app.php)
Route::post('/stripe/webhook', [\App\Http\Controllers\SubscriptionCheckoutController::class, 'webhook'])->name('stripe.webhook');

// Member Routes — male members only (admins bypass the check)
Route::middleware(['auth', 'verified', 'gender:male'])->prefix('account/member')->name('account.member.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Auth\MemberController::class, 'dashboard'])->name('dashboard');
    Route::patch('/settings', [\App\Http\Controllers\Auth\MemberController::class, 'updateSettings'])->name('settings.update');
    Route::get('/password', [\App\Http\Controllers\Auth\MemberController::class, 'showPasswordForm'])->name('password.edit');
    Route::patch('/password', [\App\Http\Controllers\Auth\MemberController::class, 'updatePassword'])->name('password.update');
    Route::get('/ratings', [\App\Http\Controllers\Auth\MemberController::class, 'ratings'])->name('ratings');
    Route::get('/favorites', [\App\Http\Controllers\Auth\MemberController::class, 'favorites'])->name('favorites');
    Route::delete('/favorites/{profile}', [\App\Http\Controllers\Auth\MemberController::class, 'removeFavorite'])->name('favorites.remove');
    Route::get('/girls-of-month', [\App\Http\Controllers\Auth\MemberController::class, 'girlsOfMonth'])->name('girls-of-month');
    Route::get('/archive', [\App\Http\Controllers\Auth\MemberController::class, 'archive'])->name('archive');
    Route::get('/reported', [\App\Http\Controllers\Auth\MemberController::class, 'reported'])->name('reported');

    // Premium membership — what unlocks profile ratings for members.
    // Mirrors the provider subscription routes; activation happens in the
    // shared Stripe webhook, not here.
    Route::prefix('membership')->name('membership.')->group(function () {
        Route::get('/', [\App\Http\Controllers\MembershipCheckoutController::class, 'index'])->name('index');
        Route::post('/{subscriptionType}/checkout', [\App\Http\Controllers\MembershipCheckoutController::class, 'checkout'])->name('checkout');
        Route::get('/success', [\App\Http\Controllers\MembershipCheckoutController::class, 'success'])->name('success');
        Route::get('/cancel', [\App\Http\Controllers\MembershipCheckoutController::class, 'cancel'])->name('cancel');
    });
});

// Dynamic Pages
Route::get('/{slug}', function ($slug) {
    $page = \App\Models\Page::where('slug', $slug)
        ->where('is_published', true)
        ->firstOrFail();
    return view('pages.show', compact('page'));
})->name('pages.show');
