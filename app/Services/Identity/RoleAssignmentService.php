<?php

namespace App\Services\Identity;

use App\Models\Identity\User;
use App\Models\People\Person;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RoleAssignmentService
{
    /**
     * Get all community IDs accessible through the user's role assignments.
     *
     * Includes role assignments belonging to the linked person.
     *
     * @return array<int, string>
     */
    public function entityIdsForUser(
        User $user,
        string $communityType
    ): array {
        $this->validateCommunityType($communityType);

        $ids = $this->entityIdsForUserAssignments(
            $user,
            $communityType
        );

        if ($user->person_id !== null) {
            $personIds = $this->entityIdsForPerson(
                $user->person,
                $communityType
            );

            $ids = array_merge($ids, $personIds);
        }

        return array_values(array_unique($ids));
    }

    /**
     * Get all community IDs accessible through a person's role assignments.
     *
     * @return array<int, string>
     */
    public function entityIdsForPerson(
        Person $person,
        string $communityType
    ): array {
        $this->validateCommunityType($communityType);

        return DB::table('person_roles')
            ->join(
                'communities',
                'communities.id',
                '=',
                'person_roles.community_id'
            )
            ->where('person_roles.person_id', $person->getKey())
            ->where('communities.type', $communityType)
            ->pluck('person_roles.community_id')
            ->all();
    }

    /**
     * Check whether the user can access a specific community.
     */
    public function userCanAccessEntity(
        User $user,
        string $communityType,
        string $communityId
    ): bool {
        $this->validateCommunityType($communityType);

        if ($user->isSuperAdmin()) {
            return true;
        }

        $hasDirectAssignment = DB::table('user_roles')
            ->join(
                'roles',
                'roles.id',
                '=',
                'user_roles.role_id'
            )
            ->join(
                'communities',
                'communities.id',
                '=',
                'user_roles.community_id'
            )
            ->where('user_roles.user_id', $user->getKey())
            ->where('user_roles.community_id', $communityId)
            ->where('communities.type', $communityType)
            ->exists();

        if ($hasDirectAssignment) {
            return true;
        }

        if ($user->person_id === null) {
            return false;
        }

        return DB::table('person_roles')
            ->join(
                'communities',
                'communities.id',
                '=',
                'person_roles.community_id'
            )
            ->where('person_roles.person_id', $user->person_id)
            ->where('person_roles.community_id', $communityId)
            ->where('communities.type', $communityType)
            ->exists();
    }

    /**
     * Get community IDs assigned directly to the user.
     *
     * @return array<int, string>
     */
    protected function entityIdsForUserAssignments(
        User $user,
        string $communityType
    ): array {
        return DB::table('user_roles')
            ->join(
                'communities',
                'communities.id',
                '=',
                'user_roles.community_id'
            )
            ->where('user_roles.user_id', $user->getKey())
            ->where('communities.type', $communityType)
            ->pluck('user_roles.community_id')
            ->all();
    }

    /**
     * Validate the requested community type.
     */
    protected function validateCommunityType(string $communityType): void
    {
        if (! in_array($communityType, ['club', 'stable'], true)) {
            throw new InvalidArgumentException(
                'Community type must be either club or stable.'
            );
        }
    }
}
