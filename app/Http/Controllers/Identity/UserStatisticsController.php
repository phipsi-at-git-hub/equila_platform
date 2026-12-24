<?php
// app/Http/Controllers/Identity/UserStatisticsController.php

namespace App\Http\Controllers\Identity;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * UserStatisticsController
 */
final class UserStatisticsController extends Controller
{
    /**
     * __invoke
     *
     * @param Request $request
     * @return Response
     */
    public function __invoke(Request $request): Response
    {
        $statistics = $request->user()
            ->statistics()
            ->first();

        return Inertia::render('Identity/UserStatistics/Pages/UserStatisticsIndex', [
            'statistics' => [
                'successful_login_count' => $statistics?->successful_login_count ?? 0,
                'first_login_at' => $statistics?->first_login_at?->toIso8601String(),
                'last_login_at' => $statistics?->last_login_at?->toIso8601String(),
            ],
        ]);
    }
}
