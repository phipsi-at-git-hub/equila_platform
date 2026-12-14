<?php
// app/Policies/Appointment/EventPolicy.php

declare(strict_types=1);

namespace App\Policies\Appointment;

use App\Models\Community\Community;
use App\Models\Event\Event;
use App\Models\Event\EventPermission;
use App\Models\Horse\Horse;
use App\Models\Identity\User;
use App\Services\Identity\RoleAssignmentService;
use Illuminate\Support\Facades\DB;

/**
 * EventPolicy
 */
final class EventPolicy
{
    public function __construct(
        private readonly CalendarPolicy $calendarPolicy,
        private readonly RoleAssignmentService $roleAssignments,
    ) {
    }

    /**
     * view
     *
     * @param User $user
     * @param Event $event
     * @param iterable $contextCalendars
     * @return bool
     */
    public function view(
        User $user,
        Event $event,
        iterable $contextCalendars = [],
    ): bool {
        if ($this->hasEventPermission($user, $event, [
            EventPermission::PERMISSION_READ,
            EventPermission::PERMISSION_WRITE,
            EventPermission::PERMISSION_MANAGE,
            EventPermission::PERMISSION_SHARE,
            EventPermission::PERMISSION_COMMENT,
        ])) {
            return true;
        }

        if ($event->visibility === Event::VISIBILITY_PRIVATE) {
            return false;
        }

        $calendar = $event->calendar;

        foreach ($contextCalendars as $contextCalendar) {
            if ($calendar && $contextCalendar->id === $calendar->id) {
                return $this->calendarPolicy->view($user, $calendar);
            }
        }

        if ($calendar && $this->calendarPolicy->view($user, $calendar)) {
            return true;
        }

        return $this->hasVisiblePublication($user, $event, $contextCalendars);
    }

    /**
     * update
     *
     * @param User $user
     * @param Event $event
     * @return bool
     */
    public function update(User $user, Event $event): bool
    {
        // Explicit event permissions always allow editing.
        if ($this->hasEventPermission($user, $event, [
            EventPermission::PERMISSION_WRITE,
            EventPermission::PERMISSION_MANAGE,
        ])) {
            return true;
        }

        // Participants may edit events regardless of visibility.
        if ($this->isParticipant($user, $event)) {
            return true;
        }

        // Calendar write access does not grant access to private events.
        if ($event->visibility === Event::VISIBILITY_PRIVATE) {
            return false;
        }

        $calendar = $event->calendar;

        return $calendar !== null
            && $this->calendarPolicy->update($user, $calendar);
    }

    /**
     * manage
     *
     * @param User $user
     * @param Event $event
     * @return bool
     */
    public function manage(User $user, Event $event): bool
    {
        return $this->hasEventPermission($user, $event, [
            EventPermission::PERMISSION_MANAGE,
        ]);
    }

    /**
     * share
     *
     * @param User $user
     * @param Event $event
     * @return bool
     */
    public function share(User $user, Event $event): bool
    {
        return $this->hasEventPermission($user, $event, [
            EventPermission::PERMISSION_SHARE,
            EventPermission::PERMISSION_MANAGE,
        ]);
    }

    /**
     * comment
     *
     * @param User $user
     * @param Event $event
     * @return bool
     */
    public function comment(User $user, Event $event): bool
    {
        if (!$event->comments_enabled) {
            return false;
        }

        if (!$this->view($user, $event)) {
            return false;
        }

        if ($this->hasEventPermission($user, $event, [
            EventPermission::PERMISSION_COMMENT,
            EventPermission::PERMISSION_WRITE,
            EventPermission::PERMISSION_MANAGE,
        ])) {
            return true;
        }

        if ($event->visibility === Event::VISIBILITY_PRIVATE) {
            return false;
        }

        $calendar = $event->calendar;

        return $calendar !== null
            && $calendar->comments_enabled
            && $this->calendarPolicy->view($user, $calendar);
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
        return $event->permissions()
            ->where('status', EventPermission::STATUS_APPROVED)
            ->whereIn('permission', $permissions)
            ->get()
            ->contains(
                fn (EventPermission $permission): bool =>
                    $this->matchesGrantee($user, $permission)
            );
    }

    /**
     * matchesGrantee
     *
     * @param User $user
     * @param EventPermission $permission
     * @return bool
     */
    private function matchesGrantee(
        User $user,
        EventPermission $permission,
    ): bool {
        return match ($permission->grantee_type) {
            EventPermission::GRANTEE_USER =>
                $permission->grantee_id === $user->id,

            EventPermission::GRANTEE_PERSON =>
                $user->person_id !== null
                && $permission->grantee_id === $user->person_id,

            EventPermission::GRANTEE_COMMUNITY =>
                $this->userCanAccessCommunity(
                    $user,
                    $permission->grantee_id,
                ),

            EventPermission::GRANTEE_HORSE =>
                $this->userOwnsHorse(
                    $user,
                    $permission->grantee_id,
                ),

            default => false,
        };
    }

    /**
     * isParticipant
     * 
     * Determine whether the user participates directly or through an owned horse.
     *
     * @param User $user
     * @param Event $event
     * @return bool
     */
    private function isParticipant(User $user, Event $event): bool
    {
        if ($user->person_id === null) {
            return false;
        }

        // Check direct person participation.
        if ($event->personParticipants()
            ->where('person_id', $user->person_id)
            ->exists()) {
            return true;
        }

        // A horse owner automatically participates when their horse is listed.
        return $event->horseParticipants()
            ->whereHas('horse', function ($query) use ($user): void {
                $query->where('owner_id', $user->person_id);
            })
            ->exists();
    }

    /**
     * userOwnsHorse
     *
     * @param User $user
     * @param string $horseId
     * @return bool
     */
    private function userOwnsHorse(
        User $user,
        string $horseId,
    ): bool {
        if ($user->person_id === null) {
            return false;
        }

        return Horse::query()
            ->whereKey($horseId)
            ->where('owner_id', $user->person_id)
            ->exists();
    }

    /**
     * userCanAccessCommunity
     *
     * @param User $user
     * @param string $communityId
     * @return bool
     */
    private function userCanAccessCommunity(
        User $user,
        string $communityId,
    ): bool {
        $community = Community::query()
            ->select(['id', 'type'])
            ->find($communityId);

        if (!$community || !in_array($community->type, ['club', 'stable'], true)) {
            return false;
        }

        return $this->roleAssignments->userCanAccessEntity(
            $user,
            $community->type,
            $community->id,
        );
    }

    /**
     * hasVisiblePublication
     *
     * @param User $user
     * @param Event $event
     * @param iterable $contextCalendars
     * @return bool
     */
    private function hasVisiblePublication(
        User $user,
        Event $event,
        iterable $contextCalendars,
    ): bool {
        $communityIds = collect($contextCalendars)
            ->filter(fn ($calendar): bool =>
                $calendar->owner_type === 'community'
                && $this->calendarPolicy->view($user, $calendar)
            )
            ->pluck('owner_id')
            ->unique()
            ->values();

        if ($communityIds->isEmpty()) {
            return false;
        }

        return DB::table('event_publications')
            ->where('event_id', $event->id)
            ->whereIn('community_id', $communityIds)
            ->where(function ($query) use ($user): void {
                $query->whereNull('group_id')
                    ->orWhereExists(function ($subQuery) use ($user): void {
                        $subQuery->selectRaw('1')
                            ->from('community_group_members')
                            ->whereColumn(
                                'community_group_members.group_id',
                                'event_publications.group_id',
                            )
                            ->where('community_group_members.user_id', $user->id)
                            ->where('community_group_members.status', 'active');
                    });
            })
            ->exists();
    }
}
