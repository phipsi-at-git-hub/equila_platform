<?php
// app/Core/Inertia/Middleware/HandleInertiaRequests.php

declare(strict_types=1);

namespace App\Core\Inertia\Middleware;

use App\Core\Localization\Localization;
use App\Core\Navigation\NavigationContext;
use Illuminate\Http\Request;
use Inertia\Middleware;

final class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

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

            'auth' => [
                'user' => fn () => $request->user()
                    ? [
                        'id' => $request->user()->id,
                        'username' => $request->user()->username,
                    ]
                    : null,
            ],

            'navigation' => fn () => app(NavigationContext::class)
                ->share($request),
        ]);
    }
}
