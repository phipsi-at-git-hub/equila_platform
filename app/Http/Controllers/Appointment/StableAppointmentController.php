<?php
// app/Http/Controllers/Appointment/StableAppointmentController.php

declare(strict_types=1);

namespace App\Http\Controllers\Appointment;

use App\Http\Controllers\Controller;
use App\Http\Resources\Appointment\AppointmentResource;
use App\Models\Identity\User;
use App\Models\Stable\Stable;
use App\Services\Appointment\AppointmentAccessService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * StableAppointmentController
 */
class StableAppointmentController extends Controller
{
    /**
     * __construct
     *
     * @param AppointmentAccessService $appointmentAccess
     * @return void
     */
    public function __construct(
        private readonly AppointmentAccessService $appointmentAccess,
    ) {
    }

    /**
     * __invoke
     *
     * @param Request $request
     * @param Stable $stable
     * @return Response
     */
    public function __invoke(Request $request, Stable $stable): Response
    {
        /** @var User $user */
        $user = $request->user();

        $calendars = $this->appointmentAccess->calendarsForStable(
            $user,
            $stable->getKey(),
        );

        $events = $this->appointmentAccess->eventsForCalendars(
            $user,
            $calendars,
        );

        foreach ($events as $event) {
            $request->attributes->set(
                'appointment_can_write_' . $event->id,
                $this->appointmentAccess->canWriteEvent($user, $event),
            );

            $request->attributes->set(
                'appointment_can_comment_' . $event->id,
                $this->appointmentAccess->canCommentOnEvent($user, $event),
            );
        }

        return Inertia::render('Appointment/Pages/AppointmentsIndex', [
            'context' => [
                'type' => 'stable',
                'id' => $stable->id,
                'name' => $stable->name,
            ],
            'calendars' => $calendars
                ->map(fn ($calendar): array => [
                    'id' => $calendar->id,
                    'name' => $calendar->name,
                    'visibility' => $calendar->visibility,
                    'commentsEnabled' => (bool) $calendar->comments_enabled,
                    'canWrite' => $this->appointmentAccess->canWriteCalendar(
                        $user,
                        $calendar,
                    ),
                    'canManage' => $this->appointmentAccess->canManageCalendar(
                        $user,
                        $calendar,
                    ),
                ])
                ->values(),
            'appointments' => AppointmentResource::collection($events)
                ->resolve($request),
        ]);
    }
}
