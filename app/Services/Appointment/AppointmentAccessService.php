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
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * AppointmentAccessService
 */
class AppointmentAccessService
{
    public function __construct(
        private readonly RoleAssignmentService $roleAssignments,
        private readonly CalendarPolicy $calendarPolicy,
        private readonly EventPolicy $eventPolicy,
    ) {
    }

    /**
     * calendarsForUser
     * 
     * Get all calendars accessible to the user.
     *
     * @param User $user
     * @return Collection
     */
    public function calendarsForUser(User $user): Collection
    {
        return Calendar::query()
            ->with(['permissions', 'ownerPermission'])
            ->where(function (Builder $query) use ($user): void {
                $query
                    ->where(function (Builder $query) use ($user): void {
                        $query
                            ->where('owner_type', 'user')
                            ->where('owner_id', $user->id);
                    })
                    ->orWhere('owner_type', 'community');
            })
            ->get()
            ->filter(fn (Calendar $calendar): bool =>
                $this->calendarPolicy->view($user, $calendar)
            )
            ->values();
    }

    /**
     * calendarsForStable
     * 
     * Get calendars belonging to a stable.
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
                'stable',
                $stableId,
            ),
            403,
        );

        return $this->calendarsForCommunity($user, $stableId);
    }

    /**
     * calendarsForClub
     * 
     * Get calendars belonging to a club.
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
                'club',
                $clubId,
            ),
            403,
        );

        return $this->calendarsForCommunity($user, $clubId);
    }

    /**
     * calendarsForCommunity
     * 
     * Get calendars belonging to a community.
     *
     * @param User $user
     * @param string $communityId
     * @return Collection
     */
    private function calendarsForCommunity(
        User $user,
        string $communityId,
    ): Collection {
        return Calendar::query()
            ->with(['permissions', 'ownerPermission'])
            ->where('owner_type', 'community')
            ->where('owner_id', $communityId)
            ->get()
            ->filter(fn (Calendar $calendar): bool =>
                $this->calendarPolicy->view($user, $calendar)
            )
            ->values();
    }

    /**
     * canReadCalendar
     * 
     * Check whether the user can read a calendar.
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
     * Check whether the user can write to a calendar.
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
     * Check whether the user can manage a calendar.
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
     * Get events belonging to or published in the supplied calendars.
     *
     * Events are loaded only once, even if they are published
     * in multiple communities.
     *
     * @param User $user
     * @param Collection $calendars
     * @return Collection
     */
    public function eventsForCalendars(
        User $user,
        Collection $calendars,
    ): Collection {
        $calendarIds = $calendars
            ->pluck('id')
            ->unique()
            ->values();

        if ($calendarIds->isEmpty()) {
            return new Collection();
        }

        $communityIds = $calendars
            ->where('owner_type', 'community')
            ->pluck('owner_id')
            ->unique()
            ->values();

        $query = Event::query()
            ->with([
                'calendar.permissions',
                'permissions',
                'personParticipants.person',
                'horseParticipants.horse',
                'author',
            ])
            ->where(function (Builder $query) use (
                $calendarIds,
                $communityIds,
            ): void {
                $query->whereIn('calendar_id', $calendarIds);

                if ($communityIds->isNotEmpty()) {
                    $query->orWhereExists(
                        function (QueryBuilder $publicationQuery) use (
                            $communityIds,
                        ): void {
                            $publicationQuery
                                ->selectRaw('1')
                                ->from('event_publications')
                                ->whereColumn(
                                    'event_publications.event_id',
                                    'events.id',
                                )
                                ->whereIn(
                                    'event_publications.community_id',
                                    $communityIds,
                                );
                        },
                    );
                }
            });

        return $query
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
     * Check whether the user can read an event.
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
     * Check whether the user can write to an event.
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
     * Check whether the user can manage an event.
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
     * Check whether the user can comment on an event.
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
