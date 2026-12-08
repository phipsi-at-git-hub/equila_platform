<?php
// app/Services/Appointment/AppointmentAccessService.php

declare(strict_types=1);

namespace App\Services\Appointment;

use App\Models\Calendar\Calendar;
use App\Models\Event\Event;
use App\Models\Identity\User;
use App\Policies\Appointment\CalendarPolicy;
use App\Policies\Appointment\EventPolicy;
use App\Services\Identity\RoleAssignmentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * AppointmentAccessService
 */
class AppointmentAccessService
{
    /**
     * __construct
     *
     * @param RoleAssignmentService $roleAssignments
     * @param CalendarPolicy $calendarPolicy
     * @param EventPolicy $eventPolicy
     * @return void
     */
    public function __construct(
        private readonly RoleAssignmentService $roleAssignments,
        private readonly CalendarPolicy $calendarPolicy,
        private readonly EventPolicy $eventPolicy,
    ) {
    }

    /**
     * calendarsForUser
     *
     * @param User $user
     * @return Collection
     */
    public function calendarsForUser(User $user): Collection
    {
        return Calendar::query()
            ->with(['permissions', 'ownerPermission'])
            ->get()
            ->filter(fn (Calendar $calendar): bool =>
                $this->calendarPolicy->view($user, $calendar)
            )
            ->values();
    }

    /**
     * calendarsForStable
     *
     * @param User $user
     * @param string $stableId
     * @return Collection
     */
    public function calendarsForStable(
        User $user,
        string $stableId,
    ): Collection {
        abort_unless(
            $this->roleAssignments->userCanAccessEntity(
                $user,
                'stable_id',
                $stableId,
            ),
            403,
        );

        return Calendar::query()
            ->with(['permissions', 'ownerPermission'])
            ->whereHas('ownerPermission', function (Builder $query) use ($stableId): void {
                $query
                    ->where('grantee_type', 'stable')
                    ->where('grantee_id', $stableId)
                    ->where('permission', 'owner')
                    ->where('status', 'approved');
            })
            ->get()
            ->filter(fn (Calendar $calendar): bool =>
                $this->calendarPolicy->view($user, $calendar)
            )
            ->values();
    }

    /**
     * calendarsForClub
     *
     * @param User $user
     * @param string $clubId
     * @return Collection
     */
    public function calendarsForClub(
        User $user,
        string $clubId,
    ): Collection {
        abort_unless(
            $this->roleAssignments->userCanAccessEntity(
                $user,
                'club_id',
                $clubId,
            ),
            403,
        );

        return Calendar::query()
            ->with(['permissions', 'ownerPermission'])
            ->whereHas('ownerPermission', function (Builder $query) use ($clubId): void {
                $query
                    ->where('grantee_type', 'club')
                    ->where('grantee_id', $clubId)
                    ->where('permission', 'owner')
                    ->where('status', 'approved');
            })
            ->get()
            ->filter(fn (Calendar $calendar): bool =>
                $this->calendarPolicy->view($user, $calendar)
            )
            ->values();
    }

    /**
     * canReadCalendar
     *
     * @param User $user
     * @param Calendar $calendar
     * @return bool
     */
    public function canReadCalendar(
        User $user,
        Calendar $calendar,
    ): bool {
        return $this->calendarPolicy->view($user, $calendar);
    }

    /**
     * canWriteCalendar
     *
     * @param User $user
     * @param Calendar $calendar
     * @return bool
     */
    public function canWriteCalendar(
        User $user,
        Calendar $calendar,
    ): bool {
        return $this->calendarPolicy->update($user, $calendar);
    }

    /**
     * canManageCalendar
     *
     * @param User $user
     * @param Calendar $calendar
     * @return bool
     */
    public function canManageCalendar(
        User $user,
        Calendar $calendar,
    ): bool {
        return $this->calendarPolicy->manage($user, $calendar);
    }

    /**
     * eventsForCalendars
     *
     * @param User $user
     * @param Collection $calendars
     * @return Collection
     */
    public function eventsForCalendars(
        User $user,
        Collection $calendars,
    ): Collection {
        $calendarIds = $calendars->pluck('id')->unique()->values();

        if ($calendarIds->isEmpty()) {
            return new Collection();
        }

        return Event::query()
            ->with([
                'sourceCalendar.ownerPermission',
                'sourceCalendar.permissions',
                'permissions',
                'calendarReferences.calendar.ownerPermission',
                'calendarReferences.calendar.permissions',
                'personParticipants.person',
                'horseParticipants.horse',
                'author',
            ])
            ->where(function (Builder $query) use ($calendarIds): void {
                $query
                    ->whereIn('source_calendar_id', $calendarIds)
                    ->orWhereHas(
                        'calendarReferences',
                        fn (Builder $referenceQuery) => $referenceQuery
                            ->whereIn('calendar_id', $calendarIds),
                    );
            })
            ->get()
            ->filter(fn (Event $event): bool =>
                $this->eventPolicy->view($user, $event, $calendars)
            )
            ->unique('id')
            ->values();
    }

    /**
     * canReadEvent
     *
     * @param User $user
     * @param Event $event
     * @param ?Collection $contextCalendars
     * @return bool
     */
    public function canReadEvent(
        User $user,
        Event $event,
        ?Collection $contextCalendars = null,
    ): bool {
        return $this->eventPolicy->view(
            $user,
            $event,
            $contextCalendars,
        );
    }

    /**
     * canWriteEvent
     *
     * @param User $user
     * @param Event $event
     * @return bool
     */
    public function canWriteEvent(User $user, Event $event): bool
    {
        return $this->eventPolicy->update($user, $event);
    }

    /**
     * canManageEvent
     *
     * @param User $user
     * @param Event $event
     * @return bool
     */
    public function canManageEvent(User $user, Event $event): bool
    {
        return $this->eventPolicy->manage($user, $event);
    }

    /**
     * canCommentOnEvent
     *
     * @param User $user
     * @param Event $event
     * @return bool
     */
    public function canCommentOnEvent(User $user, Event $event): bool
    {
        return $this->eventPolicy->comment($user, $event);
    }
}