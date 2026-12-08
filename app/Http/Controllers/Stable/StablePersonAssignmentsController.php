<?php
// app/Http/Controllers/Stable/StablePersonAssignmentController.php

declare(strict_types=1);

namespace App\Http\Controllers\Stable;

use App\Http\Controllers\Controller;
use App\Models\Identity\User;
use App\Models\People\Person;
use App\Models\Stable\Stable;
use App\Services\Identity\RoleAssignmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * StablePersonAssignmentsController
 */
class StablePersonAssignmentsController extends Controller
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
     * @param Request $request
     * @param Person $person
     * @return JsonResponse
     */
    public function __invoke(
        Request $request,
        Person $person,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        abort_unless(
            $user->isSuperAdmin() || $user->isAdmin(),
            403,
        );

        $stableIds = $this->roleAssignments->entityIdsForPerson(
            $person,
            'stable_id',
        );

        $stables = Stable::query()
            ->with('club:id,name')
            ->whereIn('id', $stableIds)
            ->orderBy('name')
            ->get();

        return response()->json(
            $stables->map(fn (Stable $stable): array => [
                'id' => $stable->id,
                'name' => $stable->name,
                'subtitle' => $stable->club?->name,
                'href' => route('stable.dashboard', $stable),
            ])->values(),
        );
    }
}
