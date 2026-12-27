<?php
// app/Core/Inertia/Middleware/HandlerInertiaRequests.php

declare(strict_types=1);

namespace App\Core\Inertia\Middleware;

use App\Core\Localization\Localization;
use App\Core\Navigation\NavigationContext;
use App\Models\System\SystemTheme;
use App\Services\System\SystemSettingService;
use App\Services\System\SystemThemeService;
use Illuminate\Http\Request;
use Inertia\Middleware;

/**
 * HandleInertiaRequests
 */
final class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /**
     * share
     *
     * @param Request $request
     * @return array
     */
    public function share(Request $request): array
    {
        $localization = app(Localization::class);

        return array_merge(parent::share($request), [
            'localization' => [
                'locale' => $localization->locale(),
                'fallbackLocale' => $localization->fallbackLocale(),
                'availableLocales' => $localization->availableLocales(),
                'messages' => $localization->allLocales(),
            ],
            'systemThemes' => fn () => app(SystemThemeService::class)->getForFrontend(), 
            'systemSettings' => fn () => app(SystemSettingService::class)->getThemeSettings(), 
            'auth' => [
                'user' => fn () => $request->user()
                    ? [
                        'id' => $request->user()->id,
                        'username' => $request->user()->username,
                        'settings' => $request->user()->settings?->only([
                            'locale_language',
                            'locale_date_format',
                            'locale_number_format',
                            'preferred_theme',
                            'preferred_theme_mode',
                            'notification_in_app',
                            'notification_email',
                            'notification_push',
                            'privacy_profile',
                            'privacy_profile_data',
                            'default_privacy_calendar',
                        ]),
                    ]
                    : null,
            ],

            'navigation' => fn () => app(NavigationContext::class)
                ->share($request),
        ]);
    }
}
