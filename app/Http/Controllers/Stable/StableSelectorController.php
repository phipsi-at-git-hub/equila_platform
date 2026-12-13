<?php
// app/Http/Controllers/Stable/StableSelectorController.php

declare(strict_types=1);

namespace App\Http\Controllers\Stable;

use App\Http\Controllers\Controller;
use App\Models\Community\Community;
use App\Models\Identity\User;
use App\Models\Stable\Stable;
use App\Services\Identity\RoleAssignmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * StableSelectorController
 */
class StableSelectorController extends Controller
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
     * @return JsonResponse
     */
    public function __invoke(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $stableIds = $this->roleAssignments->entityIdsForUser(
            $user,
            'stable',
        );

        $stables = Stable::query()
            ->with([
                'community:id,name',
                'club:id,name',
            ])
            ->whereIn('community_id', $stableIds)
            ->orderBy(
                Community::select('name')
                    ->whereColumn('communities.id', 'stables.community_id')
            )
            ->get();

        return response()->json(
            $stables->map(fn (Stable $stable): array => [
                'id' => $stable->community_id,
                'name' => $stable->community->name,
                'subtitle' => $stable->club?->name,
                'href' => route('stable.dashboard', $stable->community_id),
            ])->values(),
        );
    }
}
