<?php
// app/Http/Controllers/Stable/StableDashboardController.php

declare(strict_types=1);

namespace App\Http\Controllers\Stable;

use App\Http\Controllers\Controller;
use App\Models\Identity\User;
use App\Models\Stable\Stable;
use App\Services\Identity\RoleAssignmentService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * StableDashboardController
 */
class StableDashboardController extends Controller
{
    /**
     * __construct
     *
     * @param RoleAssignmentService $roleAssignments
     * @return void
     */
    public function __construct(
        private readonly RoleAssignmentService $roleAssignments,
    ) {
    }
    
    /**
     * __invoke
     * 
     * Display the stable dashboard.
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
            $this->roleAssignments->userCanAccessEntity(
                $user,
                'stable',
                $stable->community_id,
            ),
            403,
        );

        $stable->load([
            'community',
            'club',
        ]);

        return Inertia::render('Stable/Pages/StableDashboard', [
            'stable' => $stable,
        ]);
    }
}
