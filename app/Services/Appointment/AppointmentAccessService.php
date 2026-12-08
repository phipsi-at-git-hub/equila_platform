<?php
// app/Services/Appointment/AppointmentAccessService.php

declare(strict_types=1);

namespace App\Services\Appointment;

use App\Models\Calendar\Calendar;
use App\Models\Calendar\CalendarPermission;
use App\Models\Event\Event;
use App\Models\Event\EventPermission;
use App\Models\Horse\Horse;
use App\Models\Identity\User;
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
     * @return void
     */
    public function __construct(
        private readonly RoleAssignmentService $roleAssignments,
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
                $this->canReadCalendar($user, $calendar)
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
                $this->canReadCalendar($user, $calendar)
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
                $this->canReadCalendar($user, $calendar)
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
        if ($this->isOwner($user, $calendar)) {
            return true;
        }

        if ($this->hasCalendarPermission(
            $user,
            $calendar,
            ['read', 'write', 'manage', 'share', 'comment'],
        )) {
            return true;
        }

        $owner = $calendar->ownerPermission;

        if (
            $owner === null
            || $owner->status !== 'approved'
            || $owner->permission !== 'owner'
        ) {
            return false;
        }

        if ($owner->grantee_type === 'stable') {
            return $this->roleAssignments->userCanAccessEntity(
                $user,
                'stable_id',
                $owner->grantee_id,
            );
        }

        if ($owner->grantee_type === 'club') {
            return $this->roleAssignments->userCanAccessEntity(
                $user,
                'club_id',
                $owner->grantee_id,
            );
        }

        return false;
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
        if ($this->isOwner($user, $calendar)) {
            return true;
        }

        if ($this->hasCalendarPermission(
            $user,
            $calendar,
            ['write', 'manage'],
        )) {
            return true;
        }

        $owner = $calendar->ownerPermission;

        if (
            $owner === null
            || $owner->status !== 'approved'
            || $owner->permission !== 'owner'
        ) {
            return false;
        }

        if ($owner->grantee_type === 'stable') {
            return $user->isAdminForStable($owner->grantee_id);
        }

        if ($owner->grantee_type === 'club') {
            return $user->isAdminForClub($owner->grantee_id);
        }

        return false;
    }

    public function canManageCalendar(
        User $user,
        Calendar $calendar,
    ): bool {
        return $this->isOwner($user, $calendar)
            || $this->hasCalendarPermission($user, $calendar, ['manage']);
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
                $this->canReadEvent($user, $event, $calendars)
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
        if ($this->hasEventPermission(
            $user,
            $event,
            ['read', 'write', 'manage', 'share', 'comment'],
        )) {
            return true;
        }

        if ($event->visibility === 'private') {
            return false;
        }

        $calendars = collect();

        if ($event->sourceCalendar !== null) {
            $calendars->push($event->sourceCalendar);
        }

        foreach ($event->calendarReferences as $reference) {
            if ($reference->calendar !== null) {
                $calendars->push($reference->calendar);
            }
        }

        if ($contextCalendars !== null) {
            $allowedIds = $contextCalendars->pluck('id')->all();

            $calendars = $calendars->filter(
                fn (Calendar $calendar): bool =>
                    in_array($calendar->id, $allowedIds, true)
            );
        }

        foreach ($calendars->unique('id') as $calendar) {
            if ($this->canReadCalendar($user, $calendar)) {
                return true;
            }
        }

        return false;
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
        return $this->hasEventPermission(
            $user,
            $event,
            ['write', 'manage'],
        );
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
        return $this->hasEventPermission($user, $event, ['manage']);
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
        if (! $event->comments_enabled) {
            return false;
        }

        if (! $this->canReadEvent($user, $event)) {
            return false;
        }

        if ($this->hasEventPermission(
            $user,
            $event,
            ['comment', 'write', 'manage'],
        )) {
            return true;
        }

        if ($event->visibility === 'private') {
            return false;
        }

        $calendars = collect();

        if ($event->sourceCalendar !== null) {
            $calendars->push($event->sourceCalendar);
        }

        foreach ($event->calendarReferences as $reference) {
            if ($reference->calendar !== null) {
                $calendars->push($reference->calendar);
            }
        }

        return $calendars->contains(
            fn (Calendar $calendar): bool =>
                $calendar->comments_enabled
                && $this->canReadCalendar($user, $calendar)
        );
    }

    /**
     * isOwner
     *
     * @param User $user
     * @param Calendar $calendar
     * @return bool
     */
    private function isOwner(User $user, Calendar $calendar): bool
    {
        $owner = $calendar->ownerPermission;

        if (
            $owner === null
            || $owner->permission !== 'owner'
            || $owner->status !== 'approved'
        ) {
            return false;
        }

        return $this->matchesGrantee(
            $user,
            $owner->grantee_type,
            $owner->grantee_id,
        );
    }

    /**
     * hasCalendarPermission
     *
     * @param User $user
     * @param Calendar $calendar
     * @param array $permissions
     * @return bool
     */
    private function hasCalendarPermission(
        User $user,
        Calendar $calendar,
        array $permissions,
    ): bool {
        return $calendar->permissions->contains(
            fn (CalendarPermission $permission): bool =>
                $permission->status === 'approved'
                && in_array($permission->permission, $permissions, true)
                && $this->matchesGrantee(
                    $user,
                    $permission->grantee_type,
                    $permission->grantee_id,
                )
        );
    }

    /**
     * hasEventPermission
     *
     * @param User $user
     * @param Event $event
     * @param array $permissions
     * @return bool
     */
    private function hasEventPermission(
        User $user,
        Event $event,
        array $permissions,
    ): bool {
        $matching = $event->permissions->filter(
            fn (EventPermission $permission): bool =>
                in_array($permission->permission, $permissions, true)
                && $this->matchesGrantee(
                    $user,
                    $permission->grantee_type,
                    $permission->grantee_id,
                )
        );

        /*
         * The unique database key allows one row per grantee and permission.
         * An explicit permission therefore replaces the corresponding snapshot.
         * A denied row must not be interpreted as an approved grant.
         */
        return $matching->contains(
            fn (EventPermission $permission): bool =>
                $permission->status === 'approved'
        );
    }

    /**
     * matchesGrantee
     *
     * @param User $user
     * @param string $type
     * @param string $id
     * @return bool
     */
    private function matchesGrantee(
        User $user,
        string $type,
        string $id,
    ): bool {
        return match ($type) {
            'user' => $user->id === $id,

            'person' => $user->person_id !== null
                && $user->person_id === $id,

            'club' => $this->roleAssignments->userCanAccessEntity(
                $user,
                'club_id',
                $id,
            ),

            'stable' => $this->roleAssignments->userCanAccessEntity(
                $user,
                'stable_id',
                $id,
            ),

            'horse' => $this->userOwnsHorse($user, $id),

            default => false,
        };
    }

    /**
     * userOwnsHorse
     *
     * @param User $user
     * @param string $horseId
     * @return bool
     */
    private function userOwnsHorse(User $user, string $horseId): bool
    {
        if ($user->person_id === null) {
            return false;
        }

        return Horse::query()
            ->whereKey($horseId)
            ->where('owner_id', $user->person_id)
            ->exists();
    }
}
