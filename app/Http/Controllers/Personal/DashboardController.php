<?php
// app/Http/Controller/Personal/DashboardController.php

namespace App\Http\Controllers\Personal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia; 
use Inertia\Response;

/**
 * DashboardController
 */
final class DashboardController extends Controller
{
    /**
     * __invoke
     *
     * @param Request $request
     * @return Response
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $user->loadMissing('person'); 

        /*
        return Inertia::render('Dashboard/Pages/DashboardIndex', [
            'person' => $user->person 
                ? [
                    'first_name' => $user->person->first_name, 
                    'last_name' => $user->person->last_name, 
                ]
                : null,
        ]);
        */
        return Inertia::render('Personal/Pages/PersonalDashboard', [
            'person' => $user->person 
                ? [
                    'first_name' => $user->person->first_name, 
                    'last_name' => $user->person->last_name, 
                ]
                : null,
        ]);
    }
}
