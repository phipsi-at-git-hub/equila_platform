<?php
// app/Http/Controllers/Stable/StableDashboard.php

declare(strict_types=1);

namespace App\Http\Controllers\Stable;

use App\Http\Controllers\Concerns\ResolvesRoleAssignments;
use App\Http\Controllers\Controller;
use App\Models\Identity\User;
use App\Models\Stable\Stable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * StableDashboardController
 */
class StableDashboardController extends Controller
{
    use ResolvesRoleAssignments;

    /**
     * __invoke
     *
     * @param Request $request
     * @param Stable $stable
     * @return Response
     */
    public function __invoke(
        Request $request,
        Stable $stable,
    ): Response {
        /** @var User $user */
        $user = $request->user();

        abort_unless(
            $this->userCanAccessEntity(
                $user,
                'stable_id',
                $stable->id,
            ),
            403,
        );

        return Inertia::render('Stable/Pages/StableDashboard', [
            'stable' => $stable->load('club'),
        ]);
    }
}
