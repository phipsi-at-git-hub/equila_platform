<?php
// app/Http/Controllers/Horse/PersonalHorsesController.php

namespace App\Http\Controllers\Horse;

use App\Http\Controllers\Controller;
use App\Http\Resources\Horse\HorseResource;
use App\Models\Horses\Horse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * PersonalHorsesController
 */
final class PersonalHorsesController extends Controller
{
    /**
     * __invoke
     *
     * @param Request $request
     * @return Response
     */
    public function __invoke(Request $request): Response
    {
        $person = $request->user()->person;

        $horses = $person
            ? Horse::query()
                ->with(['stable', 'mother', 'father'])
                ->where('owner_id', $person->id)
                ->orderBy('name')
                ->get()
            : collect();

        return Inertia::render('Horse/Pages/HorsesIndex', [
            'context' => 'personal',
            'horses' => HorseResource::collection($horses)->resolve(),
        ]);
    }
}
