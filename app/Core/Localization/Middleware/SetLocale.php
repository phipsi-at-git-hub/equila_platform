<?php
// app/Core/Localization/Middleware/SetLocale.php

declare(strict_types=1);

namespace App\Core\Localization\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * SetLocale
 */
final class SetLocale
{
    /**
     * handle
     *
     * @param Request $request
     * @param Closure $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        /*
         * User-specific locale selection can be added here later.
         * Until then, the configured application default is authoritative.
         */
        $availableLocales = (array) config('localization.available_locales', ['en-US'],);
        $defaultLocal = (string) config('localization.default_locale', config('app.locale', 'en-US'),);
        $fallbackLocale = (string) config('localization.fallback_locale', config('app.fallback_locale', $defaultLocal),);
        $locale = (string) $request->session()->get('locale', $defaultLocal,); 

        if (!in_array($locale, $availableLocales, true)) {
            $locale = $fallbackLocale; 
        }

        if (!in_array($locale, $availableLocales, true)) {
            $locale = $fallbackLocale;
        }

        app()->setLocale($locale);
        app()->setFallbackLocale($fallbackLocale); 

        return $next($request);
    }
}
