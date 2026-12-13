<?php
// app/Policies/Appointment/CalendarPolicy.php

declare(strict_types=1);

namespace App\Policies\Appointment;

use App\Models\Calendar\Calendar;
use App\Models\Calendar\CalendarPermission;
use App\Models\Horse\Horse;
use App\Models\Identity\User;
use App\Services\Identity\RoleAssignmentService;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * CalendarPolicy
 */
final class CalendarPolicy
{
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

        return $this->hasCalendarPermission(
            $user,
            $calendar,
            ['read', 'write', 'manage', 'share', 'comment'],
        );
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

        if ($calendar->owner_type !== 'community') {
            return false;
        }

        $communityType = $this->communityType($calendar->owner_id);

        if (! in_array($communityType, ['club', 'stable'], true)) {
            return false;
        }

        return $this->hasAdministrativeAccess(
            $user,
            $calendar->owner_id,
            $communityType,
        );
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
     * Determine whether the user is the calendar owner.
     *
     * @param User $user
     * @param Calendar $calendar
     * @return bool
     */
    private function isOwner(User $user, Calendar $calendar): bool
    {
        if ($calendar->owner_type === 'user') {
            return $calendar->owner_id === $user->id;
        }

        if ($calendar->owner_type !== 'community') {
            return false;
        }

        $communityType = $this->communityType($calendar->owner_id);

        if (! in_array($communityType, ['club', 'stable'], true)) {
            return false;
        }

        return $this->roleAssignments->userCanAccessEntity(
            $user,
            $communityType,
            $calendar->owner_id,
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
                $permission->status === CalendarPermission::STATUS_APPROVED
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
     * Check whether the user owns the horse through their person.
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
     * for the specified community.
     *
     * @param User $user
     * @param string $communityId
     * @param string $communityType
     * @return bool
     */
    private function hasAdministrativeAccess(
        User $user,
        string $communityId,
        string $communityType,
    ): bool {
        return $this->hasAdministrativeUserRole(
            $user,
            $communityId,
            $communityType,
        ) || $this->hasAdministrativePersonRole(
            $user,
            $communityId,
            $communityType,
        );
    }

    /**
     * hasAdministrativeUserRole
     * 
     * Check administrative roles assigned directly to the user.
     *
     * @param User $user
     * @param string $communityId
     * @param string $communityType
     * @return bool
     */
    private function hasAdministrativeUserRole(
        User $user,
        string $communityId,
        string $communityType,
    ): bool {
        return $user->getConnection()
            ->table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.user_id', $user->id)
            ->where('roles.entity_type', 'user')
            ->where('roles.is_active', true)
            ->whereIn('roles.name', ['super_admin', 'admin'])
            ->where(function (QueryBuilder $query) use (
                $communityId,
                $communityType,
            ): void {
                $query
                    ->whereNull('user_roles.community_id')
                    ->orWhere(function (QueryBuilder $query) use (
                        $communityId,
                        $communityType,
                    ): void {
                        $query
                            ->where('user_roles.community_id', $communityId)
                            ->whereExists(function (QueryBuilder $communityQuery) use (
                                $communityId,
                                $communityType,
                            ): void {
                                $communityQuery
                                    ->selectRaw('1')
                                    ->from('communities')
                                    ->whereColumn(
                                        'communities.id',
                                        'user_roles.community_id',
                                    )
                                    ->where('communities.id', $communityId)
                                    ->where('communities.type', $communityType);
                            });
                    });
            })
            ->exists();
    }

    /**
     * hasAdministrativePersonRole
     * 
     * Check administrative roles assigned to the user's person.
     *
     * @param User $user
     * @param string $communityId
     * @param string $communityType
     * @return bool
     */
    private function hasAdministrativePersonRole(
        User $user,
        string $communityId,
        string $communityType,
    ): bool {
        if ($user->person_id === null) {
            return false;
        }

        return $user->getConnection()
            ->table('person_roles')
            ->join('roles', 'roles.id', '=', 'person_roles.role_id')
            ->where('person_roles.person_id', $user->person_id)
            ->where('person_roles.community_id', $communityId)
            ->where('roles.entity_type', 'person')
            ->where('roles.is_active', true)
            ->whereIn('roles.name', ['super_admin', 'admin'])
            ->whereExists(function (QueryBuilder $communityQuery) use (
                $communityId,
                $communityType,
            ): void {
                $communityQuery
                    ->selectRaw('1')
                    ->from('communities')
                    ->whereColumn(
                        'communities.id',
                        'person_roles.community_id',
                    )
                    ->where('communities.id', $communityId)
                    ->where('communities.type', $communityType);
            })
            ->exists();
    }

    /**
     * userCanAccessCommunity
     * 
     * Determine whether the user can access the specified community.
     *
     * @param User $user
     * @param string $communityId
     * @return bool
     */
    private function userCanAccessCommunity(
        User $user,
        string $communityId,
    ): bool {
        $communityType = $this->communityType($communityId);

        if (! in_array($communityType, ['club', 'stable'], true)) {
            return false;
        }

        return $this->roleAssignments->userCanAccessEntity(
            $user,
            $communityType,
            $communityId,
        );
    }

    /**
     * communityType
     * 
     * Get the type of a community.
     *
     * @param string $communityId
     * @return ?string
     */
    private function communityType(string $communityId): ?string
    {
        $type = DB::table('communities')
            ->where('id', $communityId)
            ->value('type');

        return $type === null ? null : (string) $type;
    }
}
