<?php
// app/Http/Controllers/Appointment/EventController.php

declare(strict_types=1);

namespace App\Http\Controllers\Appointment;

use App\Http\Controllers\Controller;
use App\Http\Resources\Appointment\AppointmentResource;
use App\Models\Event\Event;
use App\Models\Identity\User;
use App\Services\Appointment\AppointmentAccessService;
use App\Services\Appointment\EventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * EventController
 */
class EventController extends Controller
{
    public function __construct(
        private readonly EventService $eventService,
        private readonly AppointmentAccessService $appointmentAccess,
    ) {
    }

    /**
     * store
     *
     * Create a new event.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'startAt' => ['required', 'date'],
            'endAt' => ['nullable', 'date', 'after_or_equal:startAt'],
            'location' => ['nullable', 'string', 'max:255'],
            'calendarId' => ['required', 'uuid', 'exists:calendars,id'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $event = $this->eventService->create($user, $data);

        return $this->eventResponse($request, $user, $event, 201);
    }

    /**
     * update
     *
     * Update an existing event.
     */
    public function update(
        Request $request,
        string $event,
    ): JsonResponse {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'startAt' => ['required', 'date'],
            'endAt' => ['nullable', 'date', 'after_or_equal:startAt'],
            'location' => ['nullable', 'string', 'max:255'],
            'calendarId' => ['required', 'uuid', 'exists:calendars,id'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $updatedEvent = $this->eventService->update(
            $user,
            $event,
            $data,
        );

        return $this->eventResponse($request, $user, $updatedEvent);
    }

    /**
     * destroy
     *
     * Delete an existing event.
     */
    public function destroy(
        Request $request,
        string $event,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        $this->eventService->delete($user, $event);

        return response()->json([
            'id' => $event,
        ]);
    }

    /**
     * eventResponse
     *
     * Return the event in the same format as the initial calendar response.
     */
    private function eventResponse(
        Request $request,
        User $user,
        Event $event,
        int $status = 200,
    ): JsonResponse {
        $event->load([
            'calendar.permissions',
            'permissions',
            'author',
            'personParticipants.person',
            'horseParticipants.horse',
        ]);

        $request->attributes->set(
            'appointment_can_write_' . $event->id,
            $this->appointmentAccess->canWriteEvent($user, $event),
        );

        $request->attributes->set(
            'appointment_can_comment_' . $event->id,
            $this->appointmentAccess->canCommentOnEvent($user, $event),
        );

        return response()->json([
            'appointment' => (new AppointmentResource($event))->resolve($request),
        ], $status);
    }
}
