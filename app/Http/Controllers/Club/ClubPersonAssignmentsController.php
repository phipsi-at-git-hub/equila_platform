<?php
// app/Http/Controllers/Club/ClubPersonAssignmentsController.php

declare(strict_types=1);

namespace App\Http\Controllers\Club;

use App\Http\Controllers\Concerns\ResolvesRoleAssignments;
use App\Http\Controllers\Controller;
use App\Models\Club\Club;
use App\Models\Identity\User;
use App\Models\People\Person;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * ClubPersonAssignmentsController
 */
class ClubPersonAssignmentsController extends Controller
{
    use ResolvesRoleAssignments;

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

        $clubIds = $this->entityIdsForPerson(
            $person,
            'club_id',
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
