<?php
// app/Policies/Appointment/EventPolicy.php

declare(strict_types=1);

namespace App\Policies\Appointment;

use App\Models\Calendar\Calendar;
use App\Models\Event\Event;
use App\Models\Event\EventPermission;
use App\Models\Horse\Horse;
use App\Models\Identity\User;
use App\Services\Identity\RoleAssignmentService;
use Illuminate\Database\Eloquent\Collection;

/**
 * EventPolicy
 */
final class EventPolicy
{
    /**
     * __construct
     *
     * @param CalendarPolicy $calendarPolicy
     * @param RoleAssignmentService $roleAssignments
     * @return void
     */
    public function __construct(
        private readonly CalendarPolicy $calendarPolicy,
        private readonly RoleAssignmentService $roleAssignments,
    ) {
    }

    /**
     * view
     *
     * Determine whether the user may view the event.
     *
     * @param User $user
     * @param Event $event
     * @param ?Collection $contextCalendars
     * @return bool
     */
    public function view(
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
            if ($this->calendarPolicy->view($user, $calendar)) {
                return true;
            }
        }

        return false;
    }

    /**
     * update
     *
     * Determine whether the user may edit the event.
     *
     * @param User $user
     * @param Event $event
     * @return bool
     */
    public function update(User $user, Event $event): bool
    {
        return $this->hasEventPermission(
            $user,
            $event,
            ['write', 'manage'],
        );
    }

    /**
     * manage
     *
     * Determine whether the user may manage event permissions.
     *
     * @param User $user
     * @param Event $event
     * @return bool
     */
    public function manage(User $user, Event $event): bool
    {
        return $this->hasEventPermission(
            $user,
            $event,
            ['manage'],
        );
    }

    /**
     * share
     *
     * Determine whether the user may share the event.
     *
     * @param User $user
     * @param Event $event
     * @return bool
     */
    public function share(User $user, Event $event): bool
    {
        return $this->hasEventPermission(
            $user,
            $event,
            ['share', 'manage'],
        );
    }

    /**
     * comment
     *
     * Determine whether the user may comment on the event.
     *
     * @param User $user
     * @param Event $event
     * @return bool
     */
    public function comment(User $user, Event $event): bool
    {
        if (! $event->comments_enabled) {
            return false;
        }

        if (! $this->view($user, $event)) {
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
                && $this->calendarPolicy->view($user, $calendar)
        );
    }

    /**
     * hasEventPermission
     *
     * Check whether the user has an approved event permission.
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

        return $matching->contains(
            fn (EventPermission $permission): bool =>
                $permission->status === 'approved'
        );
    }

    /**
     * matchesGrantee
     *
     * Determine whether a permission grantee matches the user.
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
     * Determine whether the user owns the horse through their person.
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
