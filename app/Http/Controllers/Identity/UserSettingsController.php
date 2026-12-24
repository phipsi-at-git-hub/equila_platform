<?php
// app/Http/Controllers/Identity/UserSettingsController.php

namespace App\Http\Controllers\Identity;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * UserSettingsController
 */
final class UserSettingsController extends Controller
{
    /**
     * __invoke
     *
     * @param Request $request
     * @return Response
     */
    public function __invoke(Request $request): Response
    {
        $settings = $request->user()
            ->settings()
            ->firstOrFail();

        return Inertia::render('Identity/UserSettings/Pages/UserSettingsIndex', [
            'settings' => [
                'locale_language' => $settings->locale_language,
                'locale_date_format' => $settings->locale_date_format,
                'locale_number_format' => $settings->locale_number_format,

                'preferred_theme' => $settings->preferred_theme,
                'preferred_theme_mode' => $settings->preferred_theme_mode,

                'notification_in_app' => $settings->notification_in_app,
                'notification_email' => $settings->notification_email,
                'notification_push' => $settings->notification_push,

                'privacy_profile' => $settings->privacy_profile,
                'privacy_profile_data' => $settings->privacy_profile_data,
                'default_privacy_calendar' => $settings->default_privacy_calendar,
            ],
        ]);
    }

    /**
     * update
     *
     * @param Request $request
     * @return RedirectResponse
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale_language' => [
                'required',
                Rule::in(['de-DE', 'en-US']),
            ],
            'locale_date_format' => [
                'required',
                Rule::in(['de-DE', 'en-US']),
            ],
            'locale_number_format' => [
                'required',
                Rule::in(['de-DE', 'en-US']),
            ],

            'preferred_theme' => [
                'nullable',
                Rule::in(['theme-1', 'theme-2', 'theme-3', 'vice']),
            ],
            'preferred_theme_mode' => [
                'required',
                Rule::in(['system', 'light', 'dark']),
            ],

            'notification_in_app' => ['required', 'boolean'],
            'notification_email' => ['required', 'boolean'],
            'notification_push' => ['required', 'boolean'],

            'privacy_profile' => [
                'required',
                Rule::in(['public', 'protected', 'private']),
            ],
            'privacy_profile_data' => [
                'required',
                Rule::in(['public', 'protected', 'private']),
            ],
            'default_privacy_calendar' => [
                'required',
                Rule::in(['public', 'protected', 'private']),
            ],
        ]);

        $request->user()
            ->settings()
            ->firstOrFail()
            ->update($validated);

        return back()->with('success', 'Deine Einstellungen wurden gespeichert.');
    }
}
