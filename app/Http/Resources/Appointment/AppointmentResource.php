<?php
// app/Http/Resources/Appointment/AppointmentResource.php

declare(strict_types=1);

namespace App\Http\Resources\Appointment;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * AppointmentResource
 */
class AppointmentResource extends JsonResource
{
    /**
     * toArray
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        $sourceCalendar = $this->sourceCalendar;

        $calendarContexts = collect();

        if ($sourceCalendar !== null) {
            $calendarContexts->push($sourceCalendar);
        }

        foreach ($this->calendarReferences as $reference) {
            if ($reference->calendar !== null) {
                $calendarContexts->push($reference->calendar);
            }
        }

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'startAt' => $this->start_at?->toISOString(),
            'endAt' => $this->end_at?->toISOString(),
            'location' => $this->location,

            'visibility' => $this->visibility,
            'commentsEnabled' => (bool) $this->comments_enabled,

            'author' => $this->author === null
                ? null
                : [
                    'id' => $this->author->id,
                    'firstName' => $this->author->first_name,
                    'lastName' => $this->author->last_name,
                ],

            'sourceCalendar' => $sourceCalendar === null
                ? null
                : [
                    'id' => $sourceCalendar->id,
                    'name' => $sourceCalendar->name,
                ],

            'calendars' => $calendarContexts
                ->unique('id')
                ->values()
                ->map(fn ($calendar): array => [
                    'id' => $calendar->id,
                    'name' => $calendar->name,
                ]),

            'personParticipants' => $this->personParticipants
                ->map(fn ($participant): array => [
                    'id' => $participant->person?->id,
                    'firstName' => $participant->person?->first_name,
                    'lastName' => $participant->person?->last_name,
                ])
                ->values(),

            'horseParticipants' => $this->horseParticipants
                ->map(fn ($participant): array => [
                    'id' => $participant->horse?->id,
                    'name' => $participant->horse?->name,
                ])
                ->values(),

            'permissions' => [
                'canWrite' => (bool) $request->attributes->get(
                    'appointment_can_write_' . $this->id,
                    false,
                ),
                'canComment' => (bool) $request->attributes->get(
                    'appointment_can_comment_' . $this->id,
                    false,
                ),
            ],
        ];
    }
}
