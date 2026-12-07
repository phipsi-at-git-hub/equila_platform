<?php
// app/Policies/Stable/StablePolicy.php

declare(strict_types=1);

namespace App\Policies\Stable;

use App\Models\Identity\User;
use App\Models\Stable\Stable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * StablePolicy
 */
final class StablePolicy
{
    /**
     * Roles that grant administrative access to a stable.
     */
    private const ADMINISTRATIVE_ROLES = [
        'super_admin',
        'admin',
    ];

    /**
     * view
     * 
     * Determine whether the user may view the stable.
     *
     * @param User $user
     * @param Stable $stable
     * @return bool
     */
    public function view(User $user, Stable $stable): bool
    {
        return $this->hasAdministrativeUserRole($user, $stable)
            || $this->hasAdministrativePersonRole($user, $stable);
    }

    /**
     * hasAdministrativeUserRole
     * 
     * Check administrative roles assigned directly to the user.
     *
     * @param User $user
     * @param Stable $stable
     * @return bool
     */
    private function hasAdministrativeUserRole(
        User $user,
        Stable $stable
    ): bool {
        return DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.user_id', $user->id)
            ->where('roles.entity_type', 'user')
            ->where('roles.is_active', true)
            ->whereIn('roles.name', self::ADMINISTRATIVE_ROLES)
            ->where(function (Builder $query) use ($stable) {
                // Global role
                $query->where(function (Builder $query) {
                    $query->whereNull('user_roles.club_id')
                        ->whereNull('user_roles.stable_id');
                });

                // Stable-specific role
                $query->orWhere('user_roles.stable_id', $stable->id);

                // Club-specific role
                if ($stable->club_id !== null) {
                    $query->orWhere('user_roles.club_id', $stable->club_id);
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
     * @param Stable $stable
     * @return bool
     */
    private function hasAdministrativePersonRole(
        User $user,
        Stable $stable
    ): bool {
        if ($user->person_id === null) {
            return false;
        }

        return DB::table('person_roles')
            ->join('roles', 'roles.id', '=', 'person_roles.role_id')
            ->where('person_roles.person_id', $user->person_id)
            ->where('roles.entity_type', 'person')
            ->where('roles.is_active', true)
            ->whereIn('roles.name', self::ADMINISTRATIVE_ROLES)
            ->where(function (Builder $query) use ($stable) {
                // Stable-specific role
                $query->where('person_roles.stable_id', $stable->id);

                // Club-specific role
                if ($stable->club_id !== null) {
                    $query->orWhere('person_roles.club_id', $stable->club_id);
                }
            })
            ->exists();
    }
}
