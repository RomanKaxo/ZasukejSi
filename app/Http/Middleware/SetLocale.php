<?php

namespace App\Http\Middleware;

use App\Support\Locales;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Get locale from various sources in order of priority
        $locale = $request->get('locale') // URL parameter
            ?? session()->get('locale') // Session
            ?? $request->cookie('filament_language_switch_locale') // Cookie
            ?? Locales::forHost($request->getHost()) // Doména (audit M10)
            ?? config('app.locale'); // Default

        // Vypnutý jazyk (např. ruština) z dřívější relace nebo odkazu.
        if (! Locales::isSupported($locale)) {
            $locale = Locales::forHost($request->getHost()) ?? config('app.locale');
        }

        // Validate and set locale. The supported list lives in
        // config/locales.php so a new language does not need edits here.
        if (Locales::isSupported($locale)) {
            App::setLocale($locale);
            // Store in session for consistency
            if (session()->get('locale') !== $locale) {
                session()->put('locale', $locale);
            }

            // Set Carbon locale for date formatting
            Carbon::setLocale($locale);
        }

        return $next($request);
    }
}
