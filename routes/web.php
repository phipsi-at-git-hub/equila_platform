<?php

use App\Http\Controllers\Appointment\ClubAppointmentController;
use App\Http\Controllers\Appointment\EventController;
use App\Http\Controllers\Appointment\PersonalAppointmentController;
use App\Http\Controllers\Appointment\StableAppointmentController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Club\ClubDashboardController;
use App\Http\Controllers\Club\ClubPersonAssignmentsController;
use App\Http\Controllers\Club\ClubSelectorController;
use App\Http\Controllers\Horse\PersonalHorsesController;
use App\Http\Controllers\Horse\StableHorsesController;
use App\Http\Controllers\Identity\ProfileController;
use App\Http\Controllers\Identity\UserSettingsController;
use App\Http\Controllers\Identity\UserStatisticsController;
use App\Http\Controllers\Localization\LocaleController;
use App\Http\Controllers\Personal\DashboardController;
use App\Http\Controllers\RidingAccount\PersonalRidingAccountController;
use App\Http\Controllers\RidingAccount\PersonalRidingAccountDetailController;
use App\Http\Controllers\Stable\StableDashboardController;
use App\Http\Controllers\Stable\StablePersonAssignmentsController;
use App\Http\Controllers\Stable\StableSelectorController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/**
 * Routes for guests
 */
Route::middleware('guest')->group(function () {
    Route::get('/login', [
        AuthenticatedSessionController::class,
        'create',
    ])->name('login');

    Route::post('/login', [
        AuthenticatedSessionController::class,
        'store',
    ])->name('login.store');
});

/**
 * Routes for logged in users
 */
Route::middleware('auth')->group(function () {
    /**
     * Auth
     */
    Route::post('/logout', [
        AuthenticatedSessionController::class,
        'destroy',
    ])->name('logout');

    /**
     * Clustered modules
     */
    /**
     * Appointments
     *
     * General event routes, independent of the calendar owner or context.
     */
    Route::prefix('appointments')
        ->name('appointments.')
        ->group(function () {
            Route::post('/events', [
                EventController::class,
                'store',
            ])->name('events.store');

            Route::put('/events/{event}', [
                EventController::class,
                'update',
            ])->name('events.update');

            Route::delete('/events/{event}', [
                EventController::class,
                'destroy',
            ])->name('events.destroy');
        });

    /**
     * Personal
     */
    // Route::get('/personal', DashboardController::class)->name('personal.dashboard');

    Route::prefix('personal')
        ->name('personal.')
        ->group(function () {
            // Dashboard
            Route::get('/', DashboardController::class)
                ->name('dashboard');

            // Appointments
            Route::get('/appointments', PersonalAppointmentController::class)
                ->name('appointments');

            // Riding Accounts
            Route::prefix('riding-accounts')
                ->name('riding-accounts.')
                ->group(function () {
                    // Overview
                    Route::get('/', PersonalRidingAccountController::class)
                        ->name('index');

                    // Store
                    Route::post('/', [
                        PersonalRidingAccountController::class,
                        'store',
                    ])->name('store');

                    // Detail and management
                    Route::get('/{account}', [
                        PersonalRidingAccountDetailController::class,
                        'show',
                    ])->name('show');

                    Route::put('/{account}', [
                        PersonalRidingAccountDetailController::class,
                        'update',
                    ])->name('update');

                    // Owner and beneficiary
                    Route::put('/{account}/owner', [
                        PersonalRidingAccountDetailController::class,
                        'updateOwner',
                    ])->name('owner.update');

                    Route::put('/{account}/beneficiary', [
                        PersonalRidingAccountDetailController::class,
                        'updateBeneficiary',
                    ])->name('beneficiary.update');

                    // Credits and debits
                    Route::post('/{account}/credits', [
                        PersonalRidingAccountDetailController::class,
                        'credit',
                    ])->name('credits.store');

                    Route::post('/{account}/debits', [
                        PersonalRidingAccountDetailController::class,
                        'debit',
                    ])->name('debits.store');

                    // Participants
                    Route::post('/{account}/participants', [
                        PersonalRidingAccountDetailController::class,
                        'storeParticipant',
                    ])->name('participants.store');

                    Route::put('/{account}/participants/{participant}', [
                        PersonalRidingAccountDetailController::class,
                        'updateParticipant',
                    ])->name('participants.update');

                    Route::delete('/{account}/participants/{participant}', [
                        PersonalRidingAccountDetailController::class,
                        'destroyParticipant',
                    ])->name('participants.destroy');

                    // Archive and restore
                    Route::post('/{account}/archive', [
                        PersonalRidingAccountDetailController::class,
                        'archive',
                    ])->name('archive');

                    Route::post('/{account}/restore', [
                        PersonalRidingAccountDetailController::class,
                        'restore',
                    ])->name('restore');
                });

            // Clubs
            Route::get('/clubs', function () {
                return Inertia::render('Club/Pages/PersonalClubs');
            })->name('clubs');

            // Horses
            Route::get('/horses', PersonalHorsesController::class)
                ->name('horses');

            // Journal
            Route::get('/journal', function () {
                return Inertia::render('Journal/Pages/PersonalJournals');
            })->name('journals');

            // Stables
            Route::get('/stables', function () {
                return Inertia::render('Stable/Pages/PersonalStables');
            })->name('stables');

            // Tasks
            Route::get('/tasks', function () {
                return Inertia::render('Task/Pages/PersonalTasks');
            })->name('tasks');

            // Settings
            Route::get('/settings', UserSettingsController::class)
                ->name('settings');

            Route::put('/settings', [
                UserSettingsController::class,
                'update',
            ])->name('settings.update');

            // Statistics
            Route::get('/statistics', UserStatisticsController::class)
                ->name('statistics');
        });

    /**
     * Community
     */
    Route::get('/community', function () {
        return Inertia::render('Community/Pages/CommunityDashboard');
    })->name('community.dashboard');

    /**
     * Club
     */
    Route::prefix('club')
        ->name('club.')
        ->group(function () {
            Route::get('/selector', ClubSelectorController::class)
                ->name('selector');

            Route::get(
                '/person/{person}/assignments',
                ClubPersonAssignmentsController::class,
            )->name('person.assignments');

            // Dashboard
            Route::get('/{club}', ClubDashboardController::class)
                ->name('dashboard');

            // Appointments
            Route::get('/{club}/appointments', ClubAppointmentController::class)
                ->name('appointments');
        });

    /**
     * Stable
     */
    Route::prefix('stable')
        ->name('stable.')
        ->group(function () {
            Route::get('/selector', StableSelectorController::class)
                ->name('selector');

            Route::get(
                '/person/{person}/assignments',
                StablePersonAssignmentsController::class,
            )->name('person.assignments');

            // Dashboard
            Route::get('/{stable}', StableDashboardController::class)
                ->name('dashboard');

            // Horses
            Route::get('/{stable}/horses', StableHorsesController::class)
                ->name('horses');

            // Appointments
            Route::get('/{stable}/appointments', StableAppointmentController::class)
                ->name('appointments');
        });

    /**
     * Not clustered modules
     */

    // Achievements
    Route::get('/achievements', function () {
        return Inertia::render('Achievement/Pages/AchievementsIndex');
    })->name('achievements');

    // Profile
    Route::get('/profile', ProfileController::class)
        ->name('profile');

    // Settings
    Route::get('/settings', function () {
        return Inertia::render('Settings/Pages/SettingsIndex');
    })->name('settings');
});

/**
 * Routes outside middleware
 */
Route::post('/locale', [
    LocaleController::class,
    'update',
])->name('locale.update');

/**
 * Routes for development
 */
Route::get('/test', function () {
    return Inertia::render('Dev/Pages/Test');
})->name('test');

/**
 * Fallback routes
 */
Route::fallback(function () {
    // All environments -> Redirect all requests to the login page
    if (!auth()->check()) {
        return redirect()->route('login');
    }

    // Dev -> Handle all routes as requested
    if (app()->environment('local', 'development')) {
        abort(404);
    }

    // Prod -> Redirect logged in user to the dashboard
    return redirect()->route('personal.dashboard');
});
