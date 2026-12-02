<?php
// app/Http/Controllers/Concerns/ResolvesRoleAssignments.php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Models\Identity\User;
use App\Models\People\Person;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * ResolvesRoleAssignments
 */
trait ResolvesRoleAssignments
{
    /**
     * entityIdsForUser
     * 
     * Returns all entity IDs to which a user is assigned, either directly
     * or via their linked person.
     *
     * @param User $user
     * @param string $column
     * @return Collection
     */
    protected function entityIdsForUser(
        User $user,
        string $column,
    ): Collection {
        $this->validateAssignmentColumn($column);

        $userEntityIds = DB::table('user_roles')
            ->where('user_id', $user->id)
            ->whereNotNull($column)
            ->pluck($column);

        $personEntityIds = collect();

        if ($user->person_id !== null) {
            $personEntityIds = $this->entityIdsForPerson(
                Person::query()->findOrFail($user->person_id),
                $column,
            );
        }

        return $userEntityIds
            ->merge($personEntityIds)
            ->unique()
            ->values();
    }

    /**
     * entityIdsForPerson
     * 
     * Returns all entity IDs to which a person is assigned.
     *
     * @param Person $person
     * @param string $column
     * @return Collection
     */
    protected function entityIdsForPerson(
        Person $person,
        string $column,
    ): Collection {
        $this->validateAssignmentColumn($column);

        return DB::table('person_roles')
            ->where('person_id', $person->id)
            ->whereNotNull($column)
            ->pluck($column)
            ->unique()
            ->values();
    }

    /**
     * userCanAccessEntity
     * 
     * Checks whether a user has access to specific entity.
     * SuperAdmins have global access and do not
     * require an explicit entity assignment. 
     *
     * @param User $user
     * @param string $column
     * @param string $entityId
     * @return bool
     */
    protected function userCanAccessEntity(
        User $user,
        string $column,
        string $entityId,
    ): bool {
        $this->validateAssignmentColumn($column);

        if ($user->isSuperAdmin()) {
            return true;
        }

        $hasUserAssignment = DB::table('user_roles')
            ->where('user_id', $user->id)
            ->where($column, $entityId)
            ->exists();

        if ($hasUserAssignment) {
            return true;
        }

        if ($user->person_id === null) {
            return false;
        }

        return DB::table('person_roles')
            ->where('person_id', $user->person_id)
            ->where($column, $entityId)
            ->exists();
    }

    /**
     * validateAssignmentColumn
     * 
     * Allows only the two entity mapping columns.
     *
     * @param string $column
     * @return void
     */
    protected function validateAssignmentColumn(string $column): void
    {
        if (! in_array($column, ['club_id', 'stable_id'], true)) {
            throw new InvalidArgumentException(
                sprintf('Invalid assignment column: %s', $column),
            );
        }
    }
}
