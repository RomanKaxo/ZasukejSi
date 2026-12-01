<?php

use App\Http\Middleware\CheckUserGender;
use App\Http\Middleware\EnsureProfileExists;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\UpdateLastActivity;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SetLocale::class,
            UpdateLastActivity::class,
        ]);

        // CSP, HSTS a další hlavičky pro všechny odpovědi (audit M2).
        $middleware->append(SecurityHeaders::class);

        $middleware->validateCsrfTokens(except: [
            'stripe/webhook',
        ]);

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'gender' => CheckUserGender::class,
            'profile.exists' => EnsureProfileExists::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['email_change_password']);
    })->create();
