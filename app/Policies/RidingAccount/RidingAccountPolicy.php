<?php
// app/Policies/RidingAccount/RidingAccountPolicy.php

declare(strict_types=1);

namespace App\Policies\RidingAccount;

use App\Models\Community\Community;
use App\Models\Identity\User;
use App\Models\RidingAccount\RidingAccount;
use App\Models\RidingAccount\RidingAccountOrganizer;
use App\Models\RidingAccount\RidingAccountParticipant;

/**
 * RidingAccountPolicy
 */
class RidingAccountPolicy
{
    /**
     * viewBalance
     *
     * @param User $user
     * @param RidingAccount $account
     * @return bool
     */
    public function viewBalance(User $user, RidingAccount $account): bool
    {
        if ($this->hasFullAccess($user, $account)) {
            return true;
        }

        if ($this->isBeneficiary($user, $account)) {
            return in_array(
                $account->visibility,
                ['balance', 'entries', 'full'],
                true
            );
        }

        $participant = $this->findParticipant($user, $account);

        return $participant !== null
            && in_array(
                $participant->visibility,
                ['balance', 'entries', 'full'],
                true
            );
    }

    /**
     * viewEntries
     *
     * @param User $user
     * @param RidingAccount $account
     * @return bool
     */
    public function viewEntries(User $user, RidingAccount $account): bool
    {
        if ($this->hasFullAccess($user, $account)) {
            return true;
        }

        if ($this->isBeneficiary($user, $account)) {
            return in_array(
                $account->visibility,
                ['entries', 'full'],
                true
            );
        }

        $participant = $this->findParticipant($user, $account);

        return $participant !== null
            && in_array(
                $participant->visibility,
                ['entries', 'full'],
                true
            );
    }

    /**
     * manage
     *
     * @param User $user
     * @param RidingAccount $account
     * @return bool
     */
    public function manage(User $user, RidingAccount $account): bool
    {
        if ($this->hasFullAccess($user, $account)) {
            return !$this->isArchived($account);
        }

        $participant = $this->findParticipant($user, $account);

        return !$this->isArchived($account)
            && $participant !== null
            && $participant->can_manage;
    }

    /**
     * credit
     *
     * @param User $user
     * @param RidingAccount $account
     * @return bool
     */
    public function credit(User $user, RidingAccount $account): bool
    {
        if ($this->hasFullAccess($user, $account)) {
            return !$this->isArchived($account);
        }

        $participant = $this->findParticipant($user, $account);

        return !$this->isArchived($account)
            && $participant !== null
            && ($participant->can_manage || $participant->can_credit);
    }

    /**
     * debit
     *
     * @param User $user
     * @param RidingAccount $account
     * @return bool
     */
    public function debit(User $user, RidingAccount $account): bool
    {
        if ($this->hasFullAccess($user, $account)) {
            return !$this->isArchived($account);
        }

        $participant = $this->findParticipant($user, $account);

        return !$this->isArchived($account)
            && $participant !== null
            && ($participant->can_manage || $participant->can_debit);
    }

    /**
     * manageEntries
     *
     * @param User $user
     * @param RidingAccount $account
     * @return bool
     */
    public function manageEntries(User $user, RidingAccount $account): bool
    {
        if ($this->hasFullAccess($user, $account)) {
            return !$this->isArchived($account);
        }

        $participant = $this->findParticipant($user, $account);

        return !$this->isArchived($account)
            && $participant !== null
            && (
                $participant->can_manage
                || $participant->can_manage_entries
            );
    }

    /**
     * manageParticipants
     *
     * @param User $user
     * @param RidingAccount $account
     * @return bool
     */
    public function manageParticipants(User $user, RidingAccount $account): bool
    {
        if ($this->hasFullAccess($user, $account)) {
            return !$this->isArchived($account);
        }

        $participant = $this->findParticipant($user, $account);

        return !$this->isArchived($account)
            && $participant !== null
            && (
                $participant->can_manage
                || $participant->can_manage_participants
            );
    }

    /**
     * archive
     *
     * @param User $user
     * @param RidingAccount $account
     * @return bool
     */
    public function archive(User $user, RidingAccount $account): bool
    {
        return !$this->isArchived($account)
            && $this->hasFullAccess($user, $account);
    }

    /**
     * restore
     *
     * @param User $user
     * @param RidingAccount $account
     * @return bool
     */
    public function restore(User $user, RidingAccount $account): bool
    {
        return $this->isArchived($account)
            && $this->hasFullAccess($user, $account);
    }

    /**
     * hasFullAccess
     * 
     * Owners and organizers hold full rights.
     *
     * @param User $user
     * @param RidingAccount $account
     * @return bool
     */
    private function hasFullAccess(User $user, RidingAccount $account): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($this->isOwner($user, $account)) {
            return true;
        }

        return $this->isOrganizer($user, $account);
    }

    /**
     * isOwner
     *
     * @param User $user
     * @param RidingAccount $account
     * @return bool
     */
    private function isOwner(User $user, RidingAccount $account): bool
    {
        if (
            $account->owner_type === 'user'
            && $account->owner_id === $user->getKey()
        ) {
            return true;
        }

        return $account->owner_type === 'community'
            && $this->isCommunityAdministrator($user, $account->owner_id);
    }

    /**
     * isOrganizer
     *
     * @param User $user
     * @param RidingAccount $account
     * @return bool
     */
    private function isOrganizer(User $user, RidingAccount $account): bool
    {
        $directOrganizer = $account->organizers()
            ->where('organizer_type', 'user')
            ->where('organizer_id', $user->getKey())
            ->exists();

        if ($directOrganizer) {
            return true;
        }

        return $account->organizers()
            ->where('organizer_type', 'community')
            ->get()
            ->contains(
                fn (RidingAccountOrganizer $organizer): bool =>
                    $this->isCommunityAdministrator(
                        $user,
                        $organizer->organizer_id
                    )
            );
    }

    /**
     * findParticipant
     *
     * @param User $user
     * @param RidingAccount $account
     * @return ?RidingAccountParticipant
     */
    private function findParticipant(
        User $user,
        RidingAccount $account
    ): ?RidingAccountParticipant {
        $directParticipant = $account->participants()
            ->where('participant_type', 'user')
            ->where('participant_id', $user->getKey())
            ->first();

        if ($directParticipant !== null) {
            return $directParticipant;
        }

        return $account->participants()
            ->where('participant_type', 'community')
            ->get()
            ->first(
                fn (RidingAccountParticipant $participant): bool =>
                    $this->isCommunityAdministrator(
                        $user,
                        $participant->participant_id
                    )
            );
    }

    /**
     * isBeneficiary
     *
     * @param User $user
     * @param RidingAccount $account
     * @return bool
     */
    private function isBeneficiary(
        User $user,
        RidingAccount $account
    ): bool {
        $beneficiary = $account->beneficiary()
            ->with('user')
            ->first();

        return $beneficiary?->user?->getKey() === $user->getKey();
    }

    /**
     * isCommunityAdministrator
     *
     * @param User $user
     * @param string $communityId
     * @return bool
     */
    private function isCommunityAdministrator(
        User $user,
        string $communityId
    ): bool {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if (!Community::query()->whereKey($communityId)->exists()) {
            return false;
        }

        return $user->isAdminForClub($communityId)
            || $user->isAdminForStable($communityId);
    }

    /**
     * isArchived
     *
     * @param RidingAccount $account
     * @return bool
     */
    private function isArchived(RidingAccount $account): bool
    {
        return $account->archived_at !== null;
    }
}
