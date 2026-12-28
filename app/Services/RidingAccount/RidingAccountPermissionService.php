<?php
// app/Services/RidingAccount/RidingAccountPermissionService.php

declare(strict_types=1);

namespace App\Services\RidingAccount;

use App\Models\Community\Community;
use App\Models\Identity\User;
use App\Models\RidingAccount\RidingAccount;
use App\Models\RidingAccount\RidingAccountOrganizer;
use App\Models\RidingAccount\RidingAccountParticipant;
use App\Policies\RidingAccountPolicy;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * RidingAccountPermissionService
 */
class RidingAccountPermissionService
{
    /**
     * __construct
     *
     * @param RidingAccountPolicy $policy
     * @return void
     */
    public function __construct(
        private readonly RidingAccountPolicy $policy,
    ) {
    }

    /**
     * createInitialAssignments
     * 
     * Sets up the initial organizers and participants. 
     * 
     * Used exclusively during the account creation process. 
     *
     * @param RidingAccount $account
     * @param array $organizers
     * @param array $participants
     * @return void
     */
    public function createInitialAssignments(
        RidingAccount $account,
        array $organizers = [],
        array $participants = [],
    ): void {
        foreach ($organizers as $organizer) {
            $type = $organizer['type'] ?? null;
            $id = $organizer['id'] ?? null;

            $this->validateMorphTarget($type, $id, 'organizer');

            $account->organizers()->firstOrCreate([
                'organizer_type' => $type,
                'organizer_id' => $id,
            ]);
        }

        foreach ($participants as $participant) {
            $type = $participant['type'] ?? null;
            $id = $participant['id'] ?? null;

            $this->validateMorphTarget($type, $id, 'participant');

            $this->createParticipant($account, $participant);
        }
    }

    /**
     * addOrganizer
     *
     * @param User $actor
     * @param string $accountId
     * @param string $type
     * @param string $id
     * @return RidingAccountOrganizer
     */
    public function addOrganizer(
        User $actor,
        string $accountId,
        string $type,
        string $id,
    ): RidingAccountOrganizer {
        return DB::transaction(function () use (
            $actor,
            $accountId,
            $type,
            $id
        ): RidingAccountOrganizer {
            $account = $this->lockAccount($accountId);

            $this->authorize($actor, $account, 'manage');

            $this->validateMorphTarget($type, $id, 'organizer');

            return $account->organizers()->firstOrCreate([
                'organizer_type' => $type,
                'organizer_id' => $id,
            ]);
        });
    }

    /**
     * removeOrganizer
     *
     * @param User $actor
     * @param string $accountId
     * @param string $organizerId
     * @return void
     */
    public function removeOrganizer(
        User $actor,
        string $accountId,
        string $organizerId,
    ): void {
        DB::transaction(function () use (
            $actor,
            $accountId,
            $organizerId
        ): void {
            $account = $this->lockAccount($accountId);

            $this->authorize($actor, $account, 'manage');

            $account->organizers()
                ->whereKey($organizerId)
                ->delete();
        });
    }

    /**
     * addParticipant
     *
     * @param User $actor
     * @param string $accountId
     * @param array $data
     * @return RidingAccountParticipant
     */
    public function addParticipant(
        User $actor,
        string $accountId,
        array $data,
    ): RidingAccountParticipant {
        return DB::transaction(function () use (
            $actor,
            $accountId,
            $data
        ): RidingAccountParticipant {
            $account = $this->lockAccount($accountId);

            $this->authorize($actor, $account, 'manageParticipants');

            $type = $data['type'] ?? null;
            $id = $data['id'] ?? null;

            $this->validateMorphTarget($type, $id, 'participant');

            return $this->createParticipant($account, $data);
        });
    }

    /**
     * updateParticipant
     *
     * @param User $actor
     * @param string $accountId
     * @param string $participantId
     * @param array $data
     * @return RidingAccountParticipant
     */
    public function updateParticipant(
        User $actor,
        string $accountId,
        string $participantId,
        array $data,
    ): RidingAccountParticipant {
        return DB::transaction(function () use (
            $actor,
            $accountId,
            $participantId,
            $data
        ): RidingAccountParticipant {
            $account = $this->lockAccount($accountId);

            $this->authorize($actor, $account, 'manageParticipants');

            $participant = $account->participants()
                ->whereKey($participantId)
                ->lockForUpdate()
                ->firstOrFail();

            $allowed = [
                'visibility',
                'can_manage',
                'can_credit',
                'can_debit',
                'can_manage_entries',
                'can_manage_participants',
            ];

            $participant->fill(array_intersect_key(
                $data,
                array_flip($allowed)
            ));

            $this->validateVisibility($participant->visibility);

            $participant->save();

            return $participant->fresh('participant');
        });
    }

    /**
     * removeParticipant
     *
     * @param User $actor
     * @param string $accountId
     * @param string $participantId
     * @return void
     */
    public function removeParticipant(
        User $actor,
        string $accountId,
        string $participantId,
    ): void {
        DB::transaction(function () use (
            $actor,
            $accountId,
            $participantId
        ): void {
            $account = $this->lockAccount($accountId);

            $this->authorize($actor, $account, 'manageParticipants');

            $account->participants()
                ->whereKey($participantId)
                ->delete();
        });
    }

    /**
     * createParticipant
     *
     * @param RidingAccount $account
     * @param array $data
     * @return RidingAccountParticipant
     */
    private function createParticipant(
        RidingAccount $account,
        array $data,
    ): RidingAccountParticipant {
        $visibility = $data['visibility'] ?? 'balance';

        $this->validateVisibility($visibility);

        return $account->participants()->create([
            'participant_type' => $data['type'],
            'participant_id' => $data['id'],
            'visibility' => $visibility,
            'can_manage' => (bool) ($data['can_manage'] ?? false),
            'can_credit' => (bool) ($data['can_credit'] ?? false),
            'can_debit' => (bool) ($data['can_debit'] ?? false),
            'can_manage_entries' => (bool) (
                $data['can_manage_entries'] ?? false
            ),
            'can_manage_participants' => (bool) (
                $data['can_manage_participants'] ?? false
            ),
        ]);
    }

    /**
     * validateMorphTarget
     *
     * @param mixed $type
     * @param mixed $id
     * @param string $field
     * @return void
     */
    private function validateMorphTarget(
        mixed $type,
        mixed $id,
        string $field,
    ): void {
        if (!is_string($type) || !is_string($id) || $id === '') {
            throw ValidationException::withMessages([
                $field => 'The selected entity is invalid.',
            ]);
        }

        $model = match ($type) {
            'user' => User::class,
            'community' => Community::class,
            default => null,
        };

        if ($model === null || !$model::query()->whereKey($id)->exists()) {
            throw ValidationException::withMessages([
                $field => 'The selected entity is invalid.',
            ]);
        }
    }

    /**
     * validateVisibility
     *
     * @param string $visibility
     * @return void
     */
    private function validateVisibility(string $visibility): void
    {
        if (!in_array($visibility, ['balance', 'entries', 'full'], true)) {
            throw ValidationException::withMessages([
                'visibility' => 'The selected visibility is invalid.',
            ]);
        }
    }

    /**
     * lockAccount
     *
     * @param string $accountId
     * @return RidingAccount
     */
    private function lockAccount(string $accountId): RidingAccount
    {
        return RidingAccount::query()
            ->whereKey($accountId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * authorize
     *
     * @param User $actor
     * @param RidingAccount $account
     * @param string $ability
     * @return void
     */
    private function authorize(
        User $actor,
        RidingAccount $account,
        string $ability,
    ): void {
        $allowed = match ($ability) {
            'manage' => $this->policy->manage($actor, $account),
            'manageParticipants' => $this->policy->manageParticipants(
                $actor,
                $account
            ),
            default => false,
        };

        if (!$allowed) {
            throw new AuthorizationException(
                'You are not allowed to perform this operation.'
            );
        }
    }
}
