<?php
// app/Http/Controllers/Club/ClubDashboardController.php

declare(strict_types=1);

namespace App\Http\Controllers\Club;

use App\Http\Controllers\Concerns\ResolvesRoleAssignments;
use App\Http\Controllers\Controller;
use App\Models\Club\Club;
use App\Models\Identity\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * ClubDashboardController
 */
class ClubDashboardController extends Controller
{
    use ResolvesRoleAssignments;

    /**
     * __invoke
     *
     * @param Request $request
     * @param Club $club
     * @return Response
     */
    public function __invoke(
        Request $request,
        Club $club,
    ): Response {
        /** @var User $user */
        $user = $request->user();

        abort_unless(
            $this->userCanAccessEntity(
                $user,
                'club_id',
                $club->id,
            ),
            403,
        );

        return Inertia::render('Club/Pages/ClubDashboard', [
            'club' => $club,
        ]);
    }
}
