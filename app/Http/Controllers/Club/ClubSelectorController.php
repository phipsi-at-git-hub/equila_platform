<?php
// app/Http/Controllers/Club/ClubSelectorController.php

declare(strict_types=1);

namespace App\Http\Controllers\Club;

use App\Http\Controllers\Controller;
use App\Models\Club\Club;
use App\Models\Community\Community;
use App\Models\Identity\User;
use App\Services\Identity\RoleAssignmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * ClubSelectorController
 */
class ClubSelectorController extends Controller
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

        $clubIds = $this->roleAssignments->entityIdsForUser(
            $user,
            Community::TYPE_CLUB,
        );

        $clubs = Club::query()
            ->whereIn('id', $clubIds)
            ->orderBy('name')
            ->get();

        return response()->json(
            $clubs->map(fn (Club $club): array => [
                'id' => $club->id,
                'name' => $club->name,
                'subtitle' => null,
                'href' => route('club.dashboard', $club),
            ])->values(),
        );
    }
}
