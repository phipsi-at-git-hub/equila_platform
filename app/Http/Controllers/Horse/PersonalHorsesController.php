<?php
// app/Http/Controllers/Horse/PersonalHorsesController.php

namespace App\Http\Controllers\Horse;

use App\Http\Controllers\Controller;
use App\Models\Horses\Horse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PersonalHorsesController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $person = $user->person;

        $horses = $person
            ? Horse::query()
                ->with([
                    'stable',
                    'mother',
                    'father',
                ])
                ->where('owner_id', $person->id)
                ->orderBy('name')
                ->get()
            : collect();

        return Inertia::render('Horse/Pages/PersonalHorses', [
            'horses' => $horses->map(fn (Horse $horse) => [
                'id' => $horse->id,
                'name' => $horse->name,
                'birthdate' => $horse->birthdate?->toDateString(),
                'gender' => $horse->gender,
                'breed' => $horse->breed,

                'owner_id' => $horse->owner_id,

                'stable' => $horse->stable
                    ? [
                        'id' => $horse->stable->id,
                        'name' => $horse->stable->name,
                    ]
                    : null,

                'mother' => [
                    'id' => $horse->mother?->id,
                    'name' => $horse->mother?->name
                        ?? $horse->mother_name,
                ],

                'father' => [
                    'id' => $horse->father?->id,
                    'name' => $horse->father?->name
                        ?? $horse->father_name,
                ],
            ])->values(),
        ]);
    }
}
