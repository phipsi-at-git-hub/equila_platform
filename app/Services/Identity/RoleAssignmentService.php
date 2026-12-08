<?php
// app/Services/Identity/RoleAssignmentService.php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Models\Identity\User;
use App\Models\People\Person;
use Illuminate\Support\Collection;
use InvalidArgumentException;

final class RoleAssignmentService
{
    /**
     * Returns all entity IDs to which a user is assigned, either directly
     * or via their linked person.
     *
     * @return Collection<int, string>
     */
    public function entityIdsForUser(
        User $user,
        string $column,
    ): Collection {
        $this->validateAssignmentColumn($column);

        $userEntityIds = $user->roles()
            ->whereNotNull("user_roles.{$column}")
            ->pluck("user_roles.{$column}");

        $personEntityIds = collect();

        if ($user->person_id !== null) {
            $person = $user->person()->firstOrFail();

            $personEntityIds = $this->entityIdsForPerson(
                $person,
                $column,
            );
        }

        return $userEntityIds
            ->merge($personEntityIds)
            ->unique()
            ->values();
    }

    /**
     * Returns all entity IDs to which a person is assigned.
     *
     * @return Collection<int, string>
     */
    public function entityIdsForPerson(
        Person $person,
        string $column,
    ): Collection {
        $this->validateAssignmentColumn($column);

        return $person->roles()
            ->whereNotNull("person_roles.{$column}")
            ->pluck("person_roles.{$column}")
            ->unique()
            ->values();
    }

    /**
     * Checks whether a user has access to a specific entity.
     * SuperAdmins have global access and do not require an explicit
     * entity assignment.
     */
    public function userCanAccessEntity(
        User $user,
        string $column,
        string $entityId,
    ): bool {
        $this->validateAssignmentColumn($column);

        if ($user->isSuperAdmin()) {
            return true;
        }

        $hasUserAssignment = $user->roles()
            ->where("user_roles.{$column}", $entityId)
            ->exists();

        if ($hasUserAssignment) {
            return true;
        }

        if ($user->person_id === null) {
            return false;
        }

        return $user->person()
            ->firstOrFail()
            ->roles()
            ->where("person_roles.{$column}", $entityId)
            ->exists();
    }

    /**
     * Allows only the two entity mapping columns.
     */
    public function validateAssignmentColumn(string $column): void
    {
        if (! in_array($column, ['club_id', 'stable_id'], true)) {
            throw new InvalidArgumentException(
                sprintf('Invalid assignment column: %s', $column),
            );
        }
    }
}
