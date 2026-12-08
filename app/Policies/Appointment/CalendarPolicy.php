<?php
// app/Policies/Appointment/CalendarPolicy.php

declare(strict_types=1);

namespace App\Policies\Appointment;

use App\Models\Calendar\Calendar;
use App\Models\Calendar\CalendarPermission;
use App\Models\Horse\Horse;
use App\Models\Identity\User;
use App\Models\Stable\Stable;
use App\Services\Identity\RoleAssignmentService;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * CalendarPolicy
 */
final class CalendarPolicy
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
     * view
     *
     * Determine whether the user may view the calendar.
     *
     * @param User $user
     * @param Calendar $calendar
     * @return bool
     */
    public function view(User $user, Calendar $calendar): bool
    {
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

        return match ($owner->grantee_type) {
            'stable' => $this->roleAssignments->userCanAccessEntity(
                $user,
                'stable_id',
                $owner->grantee_id,
            ),

            'club' => $this->roleAssignments->userCanAccessEntity(
                $user,
                'club_id',
                $owner->grantee_id,
            ),

            default => false,
        };
    }

    /**
     * update
     *
     * Determine whether the user may write to the calendar.
     *
     * @param User $user
     * @param Calendar $calendar
     * @return bool
     */
    public function update(User $user, Calendar $calendar): bool
    {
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
            $stable = Stable::query()->find($owner->grantee_id);

            return $stable !== null
                && $this->hasAdministrativeAccess(
                    $user,
                    $stable->id,
                    $stable->club_id,
                );
        }

        if ($owner->grantee_type === 'club') {
            return $this->hasAdministrativeAccess(
                $user,
                null,
                $owner->grantee_id,
            );
        }

        return false;
    }

    /**
     * manage
     *
     * Determine whether the user may manage calendar permissions.
     *
     * @param User $user
     * @param Calendar $calendar
     * @return bool
     */
    public function manage(User $user, Calendar $calendar): bool
    {
        return $this->isOwner($user, $calendar)
            || $this->hasCalendarPermission(
                $user,
                $calendar,
                ['manage'],
            );
    }

    /**
     * share
     *
     * Determine whether the user may share the calendar.
     *
     * @param User $user
     * @param Calendar $calendar
     * @return bool
     */
    public function share(User $user, Calendar $calendar): bool
    {
        return $this->isOwner($user, $calendar)
            || $this->hasCalendarPermission(
                $user,
                $calendar,
                ['share', 'manage'],
            );
    }

    /**
     * isOwner
     *
     * Determine whether the user is the approved calendar owner.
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
     * Check whether the user has an approved calendar permission.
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

    /**
     * hasAdministrativeAccess
     *
     * Determine whether the user has an administrative role
     * for the stable or club.
     *
     * @param User $user
     * @param ?string $stableId
     * @param ?string $clubId
     * @return bool
     */
    private function hasAdministrativeAccess(
        User $user,
        ?string $stableId,
        ?string $clubId,
    ): bool {
        return $this->hasAdministrativeUserRole(
            $user,
            $stableId,
            $clubId,
        ) || $this->hasAdministrativePersonRole(
            $user,
            $stableId,
            $clubId,
        );
    }

    /**
     * hasAdministrativeUserRole
     *
     * Check administrative roles assigned directly to the user.
     *
     * @param User $user
     * @param ?string $stableId
     * @param ?string $clubId
     * @return bool
     */
    private function hasAdministrativeUserRole(
        User $user,
        ?string $stableId,
        ?string $clubId,
    ): bool {
        return $user->getConnection()
            ->table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.user_id', $user->id)
            ->where('roles.entity_type', 'user')
            ->where('roles.is_active', true)
            ->whereIn('roles.name', ['super_admin', 'admin'])
            ->where(function (QueryBuilder $query) use (
                $stableId,
                $clubId,
            ): void {
                $query->where(function (QueryBuilder $query): void {
                    $query->whereNull('user_roles.club_id')
                        ->whereNull('user_roles.stable_id');
                });

                if ($stableId !== null) {
                    $query->orWhere('user_roles.stable_id', $stableId);
                }

                if ($clubId !== null) {
                    $query->orWhere('user_roles.club_id', $clubId);
                }
            })
            ->exists();
    }

    /**
     * hasAdministrativePersonRole
     *
     * Check administrative roles assigned to the user's person.
     *
     * @param User $user
     * @param ?string $stableId
     * @param ?string $clubId
     * @return bool
     */
    private function hasAdministrativePersonRole(
        User $user,
        ?string $stableId,
        ?string $clubId,
    ): bool {
        if ($user->person_id === null) {
            return false;
        }

        return $user->getConnection()
            ->table('person_roles')
            ->join('roles', 'roles.id', '=', 'person_roles.role_id')
            ->where('person_roles.person_id', $user->person_id)
            ->where('roles.entity_type', 'person')
            ->where('roles.is_active', true)
            ->whereIn('roles.name', ['super_admin', 'admin'])
            ->where(function (QueryBuilder $query) use (
                $stableId,
                $clubId,
            ): void {
                if ($stableId !== null) {
                    $query->where('person_roles.stable_id', $stableId);
                }

                if ($clubId !== null) {
                    $method = $stableId !== null ? 'orWhere' : 'where';

                    $query->{$method}('person_roles.club_id', $clubId);
                }
            })
            ->exists();
    }
}