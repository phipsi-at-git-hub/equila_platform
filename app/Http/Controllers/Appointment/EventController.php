<?php
// app/Http/Controllers/Appointment/EventController.php

declare(strict_types=1);

namespace App\Http\Controllers\Appointment;

use App\Http\Controllers\Controller;
use App\Models\Event\Event;
use App\Models\Identity\User;
use App\Services\Appointment\EventService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * EventController
 */
class EventController extends Controller
{
    public function __construct(
        private readonly EventService $eventService,
    ) {
    }

    /**
     * store
     *
     * Create a new event.
     *
     * @param Request $request
     * @return RedirectResponse
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => [
                'required',
                'string',
                'max:200',
            ],
            'description' => [
                'nullable',
                'string',
            ],
            'startAt' => [
                'required',
                'date',
            ],
            'endAt' => [
                'nullable',
                'date',
                'after_or_equal:startAt',
            ],
            'location' => [
                'nullable',
                'string',
                'max:255',
            ],
            'calendarId' => [
                'required',
                'uuid',
                'exists:calendars,id',
            ],
        ]);

        /** @var User $user */
        $user = $request->user();

        $event = $this->eventService->create($user, $data);

        return back()->with('event', $this->serializeEvent($event));
    }

    /**
     * update
     *
     * Update an existing event.
     *
     * @param Request $request
     * @param string $event
     * @return RedirectResponse
     */
    public function update(
        Request $request,
        string $event,
    ): RedirectResponse {
        $data = $request->validate([
            'title' => [
                'required',
                'string',
                'max:200',
            ],
            'description' => [
                'nullable',
                'string',
            ],
            'startAt' => [
                'required',
                'date',
            ],
            'endAt' => [
                'nullable',
                'date',
                'after_or_equal:startAt',
            ],
            'location' => [
                'nullable',
                'string',
                'max:255',
            ],
            'calendarId' => [
                'required',
                'uuid',
                'exists:calendars,id',
            ],
        ]);

        /** @var User $user */
        $user = $request->user();

        $newEvent = $this->eventService->update(
            $user,
            $event,
            $data,
        );

        return back()->with('event', $this->serializeEvent($newEvent));
    }

    /**
     * destroy
     *
     * Delete an existing event.
     *
     * @param Request $request
     * @param string $event
     * @return RedirectResponse
     */
    public function destroy(
        Request $request,
        string $event,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        $this->eventService->delete(
            $user,
            $event,
        );

        return back()->with('deletedEventId', $event);
    }

    /**
     * serializeEvent
     *
     * @param Event $event
     * @return array
     */
    private function serializeEvent(Event $event): array
    {
        $event->load([
            'calendar',
            'author',
            'personParticipants.person',
            'horseParticipants.horse',
        ]);

        return [
            'id' => $event->id,
            'title' => $event->title,
            'description' => $event->description,
            'startAt' => $event->start_at,
            'endAt' => $event->end_at,
            'location' => $event->location,
            'visibility' => $event->visibility,
            'commentsEnabled' => (bool) $event->comments_enabled,
            'author' => $event->author,
            'sourceCalendar' => $event->calendar,
            'personParticipants' => $event->personParticipants,
            'horseParticipants' => $event->horseParticipants,
        ];
    }

}
