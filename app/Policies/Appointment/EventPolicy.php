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

        $calendar = $event->calendar;

        if (
            $calendar !== null
            && ($contextCalendars === null
                || $contextCalendars->contains(
                    fn (Calendar $contextCalendar): bool =>
                        $contextCalendar->id === $calendar->id
                ))
            && $this->calendarPolicy->view($user, $calendar)
        ) {
            return true;
        }

        if ($contextCalendars !== null) {
            return $this->hasVisiblePublication(
                $user,
                $event,
                $contextCalendars,
            );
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

        $calendar = $event->calendar;

        if (
            $calendar !== null
            && $calendar->comments_enabled
            && $this->calendarPolicy->view($user, $calendar)
        ) {
            return true;
        }

        return false;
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
        return $event->permissions->contains(
            fn (EventPermission $permission): bool =>
                $permission->status === EventPermission::STATUS_APPROVED
                && in_array($permission->permission, $permissions, true)
                && $this->matchesGrantee(
                    $user,
                    $permission->grantee_type,
                    $permission->grantee_id,
                ),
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

            'community' => $this->userCanAccessCommunity($user, $id),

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

    /**
     * userCanAccessCommunity
     * 
     * Check whether the user can access the specified community.
     *
     * @param User $user
     * @param string $communityId
     * @return bool
     */
    private function userCanAccessCommunity(
        User $user,
        string $communityId,
    ): bool {
        $communityType = DB::table('communities')
            ->where('id', $communityId)
            ->value('type');

        if (! in_array($communityType, ['club', 'stable'], true)) {
            return false;
        }

        return $this->roleAssignments->userCanAccessEntity(
            $user,
            (string) $communityType,
            $communityId,
        );
    }

    /**
     * hasVisiblePublication
     * 
     * Check whether the event has a visible publication
     * in one of the supplied community calendars.
     *
     * @param User $user
     * @param Event $event
     * @param Collection $contextCalendars
     * @return bool
     */
    private function hasVisiblePublication(
        User $user,
        Event $event,
        Collection $contextCalendars,
    ): bool {
        $communityIds = $contextCalendars
            ->where('owner_type', 'community')
            ->filter(fn (Calendar $calendar): bool =>
                $this->calendarPolicy->view($user, $calendar)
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
                $query
                    ->whereNull('group_id')
                    ->orWhereExists(
                        function ($groupQuery) use ($user): void {
                            $groupQuery
                                ->selectRaw('1')
                                ->from('community_group_members')
                                ->whereColumn(
                                    'community_group_members.group_id',
                                    'event_publications.group_id',
                                )
                                ->where(
                                    'community_group_members.user_id',
                                    $user->id,
                                )
                                ->where(
                                    'community_group_members.status',
                                    'active',
                                );
                        },
                    );
            })
            ->exists();
    }
}
