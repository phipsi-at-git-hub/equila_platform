<?php
// app/Services/Appointment/EventService.php

declare(strict_types=1);

namespace App\Services\Appointment;

use App\Models\Calendar\Calendar;
use App\Models\Event\Event;
use App\Models\Identity\User;
use App\Policies\Appointment\CalendarPolicy;
use App\Policies\Appointment\EventPolicy;
use Illuminate\Support\Facades\DB;

/**
 * EventService
 */
class EventService
{
    public function __construct(
        private readonly CalendarPolicy $calendarPolicy,
        private readonly EventPolicy $eventPolicy,
    ) {
    }

    /**
     * create
     *
     * Create a new event.
     *
     * @param User $user
     * @param array $data
     * @return Event
     */
    public function create(User $user, array $data): Event
    {
        return DB::transaction(function () use ($user, $data): Event {
            $calendar = Calendar::query()
                ->findOrFail($data['calendarId']);

            abort_unless(
                $this->calendarPolicy->update($user, $calendar),
                403,
            );

            $event = new Event();

            $event->title = $data['title'];
            $event->description = $data['description'] ?? null;
            $event->start_at = $data['startAt'];
            $event->end_at = $data['endAt'] ?? null;
            $event->location = $data['location'] ?? null;
            $event->author_user_id = $user->id;
            $event->calendar_id = $calendar->id;
            $event->visibility = $data['visibility'] ?? 'protected';
            $event->comments_enabled = $data['commentsEnabled'] ?? true;
            $event->created_by = $user->id;
            $event->updated_by = $user->id;

            $event->save();

            return $event;
        });
    }

    /**
     * update
     *
     * Update an existing event.
     *
     * @param User $user
     * @param string $eventId
     * @param array $data
     * @return Event
     */
    public function update(
        User $user,
        string $eventId,
        array $data,
    ): Event {
        return DB::transaction(function () use (
            $user,
            $eventId,
            $data,
        ): Event {
            $event = Event::query()
                ->whereKey($eventId)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $this->eventPolicy->update($user, $event),
                403,
            );

            $calendar = Calendar::query()
                ->findOrFail($data['calendarId']);

            abort_unless(
                $this->calendarPolicy->update($user, $calendar),
                403,
            );

            $event->title = $data['title'];
            $event->description = $data['description'] ?? null;
            $event->start_at = $data['startAt'];
            $event->end_at = $data['endAt'] ?? null;
            $event->location = $data['location'] ?? null;
            $event->calendar_id = $calendar->id;

            if (array_key_exists('visibility', $data)) {
                $event->visibility = $data['visibility'];
            }

            if (array_key_exists('commentsEnabled', $data)) {
                $event->comments_enabled = $data['commentsEnabled'];
            }

            $event->updated_by = $user->id;

            $event->save();

            return $event;
        });
    }

    /**
     * delete
     *
     * Delete an existing event.
     *
     * @param User $user
     * @param string $eventId
     * @return void
     */
    public function delete(User $user, string $eventId): void
    {
        DB::transaction(function () use ($user, $eventId): void {
            $event = Event::query()
                ->whereKey($eventId)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $this->eventPolicy->manage($user, $event),
                403,
            );

            $event->delete();
        });
    }

    /**
     * Resolves the effective color definition of an event.
     *
     * An event uses its own color definition when available.
     * Otherwise, the color definition of its calendar is inherited.
     *
     * @param Event $event
     * @return array{color_origin: string, color_value: string}
     */
    private function resolveColor(Event $event): array
    {
        if (
            $event->color_origin !== null
            && $event->color_value !== null
        ) {
            return [
                'color_origin' => $event->color_origin,
                'color_value' => $event->color_value,
            ];
        }

        return [
            'color_origin' => $event->calendar->color_origin,
            'color_value' => $event->calendar->color_value,
        ];
    }
}
