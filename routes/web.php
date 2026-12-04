<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Club\ClubDashboardController;
use App\Http\Controllers\Club\ClubPersonAssignmentsController;
use App\Http\Controllers\Club\ClubSelectorController;
use App\Http\Controllers\Localization\LocaleController;
use App\Http\Controllers\Personal\DashboardController;
use App\Http\Controllers\ProfileController;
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
     * Personal
     */
    //Route::get('/personal', DashboardController::class)->name('personal.dashboard');
    Route::prefix('personal')
        ->name('personal.')
        ->group(function () {
            Route::get('/', DashboardController::class)
                ->name('dashboard'); 
        }); 

    // Community
    Route::get('/community', function () {
        return Inertia::render('Community/Pages/CommunityDashboard');
    })->name('community.dashboard');

    // Club
    Route::prefix('club')
        ->name('club.')
        ->group(function () {
            Route::get('/selector', ClubSelectorController::class)->name('selector');

            Route::get(
                '/person/{person}/assignments',
                ClubPersonAssignmentsController::class,
            )->name('person.assignments');

            Route::get('/{club}', ClubDashboardController::class)->name('dashboard');
        });

    // Stable
    Route::prefix('stable')
        ->name('stable.')
        ->group(function () {
            Route::get('/selector', StableSelectorController::class)
                ->name('selector');

            Route::get(
                '/person/{person}/assignments',
                StablePersonAssignmentsController::class,
            )->name('person.assignments');

            Route::get('/{stable}', StableDashboardController::class)
                ->name('dashboard');
        });

    /**
     * Not clustered modules
     */
    // Profile
    Route::get('/profile', ProfileController::class)->name('profile'); 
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
Route::get('/test', function () { return Inertia::render('Dev/Pages/Test'); })->name('test'); 

/**
 * Fallback routes
 */
Route::fallback(function () {
    // All environments -> Redirect too all requests to the login page
    if (!auth()->check()) {
        return redirect()->route('login');
    }

    // Dev -> Handle all routes as they requested
    if (app()->environment('local', 'development')) {
        abort(404);
    }

    // Prod -> Redirect logged in user to the dashboard
    return redirect()->route('personal.dashboard');
});

/*
Route::get('/', function () { return Inertia::render('Platform/Pages/Dashboard'); })->name('platform.dashboard');
*/
