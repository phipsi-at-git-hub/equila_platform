<?php

declare(strict_types=1);

namespace App\Http\Controllers\Organizations;

use App\Http\Controllers\Concerns\ResolvesOrganizationAssignments;
use App\Models\Identity\User;
use App\Models\Organizations\Stable;
use App\Models\People\Person;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * StableController
 */
final class StableController
{
    use ResolvesOrganizationAssignments;

    /**
     * selector
     * 
     * Returns all stables of the logged in user 
     * for the StableSelector
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function selector(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $stableIds = $this->organizationIdsForUser(
            $user,
            'stable_id',
        );

        $stables = Stable::query()
            ->with('club:id,name')
            ->whereIn('id', $stableIds)
            ->orderBy('name')
            ->get(['id', 'name', 'club_id']);

        return response()->json(
            $stables->map(fn (Stable $stable): array => [
                'id' => $stable->id,
                'name' => $stable->name,
                'subtitle' => $stable->club?->name,
                'href' => route('stable.dashboard', $stable),
            ])->values(),
        );
    }

    /**
     * byPerson
     * 
     * Returns the stables belonging to a specific person. 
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

        $stableIds = $this->organizationIdsForPerson(
            $person,
            'stable_id',
        );

        $stables = Stable::query()
            ->with('club:id,name')
            ->whereIn('id', $stableIds)
            ->orderBy('name')
            ->get(['id', 'name', 'club_id']);

        return response()->json(
            $stables->map(fn (Stable $stable): array => [
                'id' => $stable->id,
                'name' => $stable->name,
                'subtitle' => $stable->club?->name,
                'href' => route('stable.dashboard', $stable),
            ])->values(),
        );
    }

    /**
     * dashboard
     * 
     * Displays the dashboard for a specific stable.
     *
     * @param Request $request
     * @param Stable $stable
     * @return Response
     */
    public function dashboard(
        Request $request,
        Stable $stable,
    ): Response {
        /** @var User $user */
        $user = $request->user();

        abort_unless(
            $this->userCanAccessOrganization(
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
