<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Personal\DashboardController;
use App\Http\Controllers\Localization\LocaleController;
use App\Http\Controllers\Organizations\ClubController;
use App\Http\Controllers\Organizations\StableController;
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
     * Dashboards
     */
    /*
    Route::prefix('dashboard')
        ->name('dashboard')
        ->group(function () {
            Route::get('/', DashboardController::class)
                ->name(''); 
        });
    */
    // Start
    //Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Personal
    /*
    Route::get('/personal', function () {
        return Inertia::render('Personal/Pages/PersonalDashboard');
    })->name('personal.dashboard');
    */
    Route::get('/personal', DashboardController::class)
        ->name('personal.dashboard');

    // Community
    Route::get('/community', function () {
        return Inertia::render('Community/Pages/CommunityDashboard');
    })->name('community.dashboard');

    // Stable
    /*
    Route::get('/stable', function () {
        return Inertia::render('Stable/Pages/StableDashboard');
    })->name('stable.dashboard');
    */

    Route::get('/stable_selector', [
        StableController::class, 
        'selector',
    ])->name('stable.selector'); 

    Route::get('/stable_by_person/{person}', [
        StableController::class, 
        'byPerson',
    ])->name('stable.by-person');

    Route::get('/stable/{stable}', [
        StableController::class, 
        'dashboard',
    ])->name('stable.dashboard');

    // Club
    /*
    Route::get('/club', function () {
        return Inertia::render('Club/Pages/ClubDashboard');
    })->name('club.dashboard');
    */

    Route::get('/club_selector', [
        ClubController::class, 
        'selector',
    ])->name('club.selector'); 

    Route::get('/club_by_person/{person}', [
        ClubController::class, 
        'byPerson',
    ])->name('club.by-person'); 

    Route::get('/club/{club}', [
        ClubController::class, 
        'dashboard',
    ])->name('club.dashboard');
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
