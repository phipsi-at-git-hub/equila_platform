<?php
// app/Http/Controller/Dashboard/DashboardController.php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia; 
use Inertia\Response;

final class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $user->loadMissing('person'); 

        return Inertia::render('Dashboard/Pages/DashboardIndex', [
            'person' => $user->person 
                ? [
                    'first_name' => $user->person->first_name, 
                    'last_name' => $user->person->last_name, 
                ]
                : null,
        ]);
    }
}