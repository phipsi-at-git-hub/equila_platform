<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Models\Identity\User;
use App\Models\People\Person;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * ResolvesOrganizationAssignments
 */
trait ResolvesOrganizationAssignments
{
    /**
     * organizationIdsForUser
     *
     * @param User $user
     * @param string $column
     * @return Collection
     */
    private function organizationIdsForUser(
        User $user,
        string $column,
    ): Collection {
        $this->validateOrganizationColumn($column);

        $ids = DB::table('user_roles')
            ->where('user_id', $user->id)
            ->whereNotNull($column)
            ->pluck($column);

        if ($user->person_id) {
            $personIds = DB::table('person_roles')
                ->where('person_id', $user->person_id)
                ->whereNotNull($column)
                ->pluck($column);

            $ids = $ids->merge($personIds);
        }

        return $ids->unique()->values();
    }

    /**
     * organizationIdsForPerson
     *
     * @param Person $person
     * @param string $column
     * @return Collection
     */
    private function organizationIdsForPerson(
        Person $person,
        string $column,
    ): Collection {
        $this->validateOrganizationColumn($column);

        return DB::table('person_roles')
            ->where('person_id', $person->id)
            ->whereNotNull($column)
            ->pluck($column)
            ->unique()
            ->values();
    }

    /**
     * userCanAccessOrganization
     *
     * @param User $user
     * @param string $column
     * @param string $organizationId
     * @return bool
     */
    private function userCanAccessOrganization(
        User $user,
        string $column,
        string $organizationId,
    ): bool {
        $this->validateOrganizationColumn($column);

        if ($user->isSuperAdmin()) {
            return true;
        }

        $hasUserAssignment = DB::table('user_roles')
            ->where('user_id', $user->id)
            ->where($column, $organizationId)
            ->exists();

        if ($hasUserAssignment) {
            return true;
        }

        if (!$user->person_id) {
            return false;
        }

        return DB::table('person_roles')
            ->where('person_id', $user->person_id)
            ->where($column, $organizationId)
            ->exists();
    }

    /**
     * validateOrganizationColumn
     *
     * @param string $column
     * @return void
     */
    private function validateOrganizationColumn(string $column): void
    {
        if (!in_array($column, ['stable_id', 'club_id'], true)) {
            throw new InvalidArgumentException(
                'Invalid organization assignment column.',
            );
        }
    }
}
