<?php

declare(strict_types=1);

namespace App\Http\Controllers\Organizations;

use App\Http\Controllers\Concerns\ResolvesOrganizationAssignments;
use App\Models\Identity\User;
use App\Models\Organizations\Club;
use App\Models\People\Person;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * ClubController
 */
final class ClubController
{
    use ResolvesOrganizationAssignments;

    /**
     * selector
     * 
     * Returns the clubs of the logged in user
     * for the ClubSelector
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function selector(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $clubIds = $this->organizationIdsForUser(
            $user,
            'club_id',
        );

        $clubs = Club::query()
            ->whereIn('id', $clubIds)
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json(
            $clubs->map(fn (Club $club): array => [
                'id' => $club->id,
                'name' => $club->name,
                'subtitle' => null,
                'href' => route('club.dashboard', $club),
            ])->values(),
        );
    }

    /**
     * byPerson
     * 
     * Returns the associations for a specific person.
     * This endpoint is intended for administrative call.
     *
     * @param Request $request
     * @param Person $person
     * @return JsonResponse
     */
    public function byPerson(
        Request $request,
        Person $person,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        abort_unless(
            $user->isSuperAdmin() || $user->isAdmin(),
            403,
        );

        $clubIds = $this->organizationIdsForPerson(
            $person,
            'club_id',
        );

        $clubs = Club::query()
            ->whereIn('id', $clubIds)
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json(
            $clubs->map(fn (Club $club): array => [
                'id' => $club->id,
                'name' => $club->name,
                'subtitle' => null,
                'href' => route('club.dashboard', $club),
            ])->values(),
        );
    }

    /**
     * dashboard
     * 
     * Displays the dashboard for a specific club.
     *
     * @param Request $request
     * @param Club $club
     * @return Response
     */
    public function dashboard(
        Request $request,
        Club $club,
    ): Response {
        /** @var User $user */
        $user = $request->user();

        abort_unless(
            $this->userCanAccessOrganization(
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
