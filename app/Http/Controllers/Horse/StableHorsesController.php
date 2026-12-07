<?php
// app/Http/Controllers/Horse/StableHorsesController.php

namespace App\Http\Controllers\Horse;

use App\Http\Controllers\Controller;
use App\Http\Resources\Horse\HorseResource;
use App\Models\Horses\Horse;
use App\Models\Stable\Stable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * StableHorsesController
 */
final class StableHorsesController extends Controller
{
    /**
     * __invoke
     *
     * @param Request $request
     * @param Stable $stable
     * @return Response
     */
    public function __invoke(Request $request, Stable $stable): Response
    {
        $this->authorize('view', $stable);

        $horses = Horse::query()
            ->with(['stable', 'mother', 'father'])
            ->where('stable_id', $stable->id)
            ->orderBy('name')
            ->get();

        return Inertia::render('Horse/Pages/HorsesIndex', [
            'context' => 'stable',
            'horses' => HorseResource::collection($horses)->resolve(),
        ]);
    }
}
