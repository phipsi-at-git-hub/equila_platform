<?php
// app/Http/Resources/Horse/HorseResource.php

namespace App\Http\Resources\Horse;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * HorseResource
 */
class HorseResource extends JsonResource
{
    /**
     * toArray
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'birthdate' => $this->birthdate?->toDateString(),
            'gender' => $this->gender,
            'breed' => $this->breed,

            'owner_id' => $this->owner_id,

            'stable' => $this->stable
                ? [
                    'id' => $this->stable->id,
                    'name' => $this->stable->name,
                ]
                : null,

            'mother' => [
                'id' => $this->mother?->id,
                'name' => $this->mother?->name
                    ?? $this->mother_name,
            ],

            'father' => [
                'id' => $this->father?->id,
                'name' => $this->father?->name
                    ?? $this->father_name,
            ],
        ];
    }
}
