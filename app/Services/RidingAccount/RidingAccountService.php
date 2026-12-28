<?php
// app/Services/RidingAccount/RidingAccountService.php

declare(strict_types=1);

namespace App\Services\RidingAccount;

use App\Models\Community\Community;
use App\Models\Identity\User;
use App\Models\People\Person;
use App\Models\RidingAccount\RidingAccount;
use App\Models\RidingAccount\RidingAccountCreditType;
use App\Policies\RidingAccountPolicy;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * RidingAccountService
 */
class RidingAccountService
{
    /**
     * __construct
     *
     * @param RidingAccountPolicy $policy
     * @param RidingAccountPermissionService $permissionService
     * @return void
     */
    public function __construct(
        private readonly RidingAccountPolicy $policy,
        private readonly RidingAccountPermissionService $permissionService,
    ) {
    }

    /**
     * createAccount
     *
     * @param User $actor
     * @param array $data
     * @return RidingAccount
     */
    public function createAccount(
        User $actor,
        array $data,
    ): RidingAccount {
        return DB::transaction(function () use (
            $actor,
            $data
        ): RidingAccount {
            $creditType = RidingAccountCreditType::query()
                ->whereKey($data['credit_type_id'] ?? null)
                ->where('is_active', true)
                ->first();

            if ($creditType === null) {
                throw ValidationException::withMessages([
                    'credit_type_id' => 'The selected credit type is invalid or inactive.',
                ]);
            }

            $beneficiary = Person::query()
                ->find($data['beneficiary_person_id'] ?? null);

            if ($beneficiary === null) {
                throw ValidationException::withMessages([
                    'beneficiary_person_id' => 'The selected beneficiary does not exist.',
                ]);
            }

            $ownerType = $data['owner_type'] ?? 'user';
            $ownerId = $data['owner_id'] ?? $actor->getKey();

            $this->validateMorphTarget($ownerType, $ownerId, 'owner');

            if (!$this->canActForOwner($actor, $ownerType, $ownerId)) {
                throw new AuthorizationException(
                    'You are not allowed to create an account for this owner.'
                );
            }

            $visibility = $data['visibility'] ?? 'balance';
            $this->validateVisibility($visibility);

            $expiresAt = $data['expires_at'] ?? null;

            $account = RidingAccount::query()->create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'owner_type' => $ownerType,
                'owner_id' => $ownerId,
                'beneficiary_person_id' => $beneficiary->getKey(),
                'credit_type_id' => $creditType->getKey(),
                'balance' => '0.0000',
                'expires_at' => $expiresAt,
                'status' => 'active',
                'visibility' => $visibility,
            ]);

            $this->permissionService->createInitialAssignments(
                $account,
                $data['organizers'] ?? [],
                $data['participants'] ?? [],
            );

            return $account->fresh([
                'creditType',
                'beneficiary.user',
                'organizers.organizer',
                'participants.participant',
            ]);
        });
    }

    /**
     * updateAccount
     * 
     * Updates only those master data field that are modifiable. 
     * 
     * Owner, beneficiary, and credit type remain immutable. 
     *
     * @param User $actor
     * @param string $accountId
     * @param array $data
     * @return RidingAccount
     */
    public function updateAccount(
        User $actor,
        string $accountId,
        array $data,
    ): RidingAccount {
        return DB::transaction(function () use (
            $actor,
            $accountId,
            $data
        ): RidingAccount {
            $account = $this->lockAccount($accountId);

            $this->authorize($actor, $account, 'manage');

            $allowed = [
                'name',
                'description',
                'expires_at',
                'status',
                'visibility',
            ];

            $account->fill(array_intersect_key(
                $data,
                array_flip($allowed)
            ));

            $this->validateAccountStatus($account->status);
            $this->validateVisibility($account->visibility);

            $account->save();

            return $account->fresh([
                'creditType',
                'beneficiary.user',
                'organizers.organizer',
                'participants.participant',
            ]);
        });
    }

    /**
     * pauseAccount
     *
     * @param User $actor
     * @param string $accountId
     * @return RidingAccount
     */
    public function pauseAccount(
        User $actor,
        string $accountId,
    ): RidingAccount {
        return $this->updateAccount($actor, $accountId, [
            'status' => 'paused',
        ]);
    }

    /**
     * activateAccount
     *
     * @param User $actor
     * @param string $accountId
     * @return RidingAccount
     */
    public function activateAccount(
        User $actor,
        string $accountId,
    ): RidingAccount {
        return $this->updateAccount($actor, $accountId, [
            'status' => 'active',
        ]);
    }

    /**
     * completeAccount
     *
     * @param User $actor
     * @param string $accountId
     * @return RidingAccount
     */
    public function completeAccount(
        User $actor,
        string $accountId,
    ): RidingAccount {
        return $this->updateAccount($actor, $accountId, [
            'status' => 'completed',
        ]);
    }

    /**
     * archiveAccount
     * 
     * Archives an account without deleting its entries or master data. 
     *
     * @param User $actor
     * @param string $accountId
     * @param ?string $reason
     * @return RidingAccount
     */
    public function archiveAccount(
        User $actor,
        string $accountId,
        ?string $reason = null,
    ): RidingAccount {
        return DB::transaction(function () use (
            $actor,
            $accountId,
            $reason
        ): RidingAccount {
            $account = $this->lockAccount($accountId);

            $this->authorize($actor, $account, 'archive');

            $account->archived_at = now();
            $account->archived_by = $actor->getKey();
            $account->archive_reason = $reason;
            $account->save();

            DB::table('riding_account_lifecycle_events')->insert([
                'id' => (string) Str::uuid(),
                'riding_account_id' => $account->getKey(),
                'action' => 'archived',
                'reason' => $reason,
                'created_by' => $actor->getKey(),
                'created_at' => now(),
            ]);

            return $account->fresh([
                'creditType',
                'beneficiary.user',
            ]);
        });
    }

    /**
     * restoreAccount
     * 
     * Restores an archived account. 
     * 
     * The functional status remains unchanged Therefore, an account 
     * that was previously paused or closed will not automatically 
     * become active. 
     *
     * @param User $actor
     * @param string $accountId
     * @param ?string $reason
     * @return RidingAccount
     */
    public function restoreAccount(
        User $actor,
        string $accountId,
        ?string $reason = null,
    ): RidingAccount {
        return DB::transaction(function () use (
            $actor,
            $accountId,
            $reason
        ): RidingAccount {
            $account = $this->lockAccount($accountId);

            $this->authorize($actor, $account, 'restore');

            $account->archived_at = null;
            $account->archived_by = null;
            $account->archive_reason = null;
            $account->save();

            DB::table('riding_account_lifecycle_events')->insert([
                'id' => (string) Str::uuid(),
                'riding_account_id' => $account->getKey(),
                'action' => 'restored',
                'reason' => $reason,
                'created_by' => $actor->getKey(),
                'created_at' => now(),
            ]);

            return $account->fresh([
                'creditType',
                'beneficiary.user',
            ]);
        });
    }

    /**
     * getAccount
     *
     * @param User $actor
     * @param string $accountId
     * @return RidingAccount
     */
    public function getAccount(
        User $actor,
        string $accountId,
    ): RidingAccount {
        $account = RidingAccount::query()
            ->with([
                'creditType',
                'beneficiary.user',
                'organizers.organizer',
                'participants.participant',
            ])
            ->findOrFail($accountId);

        $this->authorize($actor, $account, 'viewBalance');

        return $account;
    }

    /**
     * getLifecycleEvents
     *
     * @param User $actor
     * @param string $accountId
     * @return array
     */
    public function getLifecycleEvents(
        User $actor,
        string $accountId,
    ): array {
        $account = RidingAccount::query()->findOrFail($accountId);

        $this->authorize($actor, $account, 'viewBalance');

        return DB::table('riding_account_lifecycle_events')
            ->where('riding_account_id', $account->getKey())
            ->orderBy('created_at')
            ->get()
            ->all();
    }

    /**
     * canActForOwner
     *
     * @param User $actor
     * @param string $ownerType
     * @param string $ownerId
     * @return bool
     */
    private function canActForOwner(
        User $actor,
        string $ownerType,
        string $ownerId,
    ): bool {
        if ($actor->isSuperAdmin()) {
            return true;
        }

        if ($ownerType === 'user') {
            return $ownerId === $actor->getKey();
        }

        if ($ownerType !== 'community') {
            return false;
        }

        return $this->isCommunityAdministrator($actor, $ownerId);
    }

    /**
     * isCommunityAdministrator
     *
     * @param User $actor
     * @param string $communityId
     * @return bool
     */
    private function isCommunityAdministrator(
        User $actor,
        string $communityId,
    ): bool {
        if ($actor->isSuperAdmin()) {
            return true;
        }

        if (!Community::query()->whereKey($communityId)->exists()) {
            return false;
        }

        return $actor->isAdminForClub($communityId)
            || $actor->isAdminForStable($communityId);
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
     * validateAccountStatus
     *
     * @param string $status
     * @return void
     */
    private function validateAccountStatus(string $status): void
    {
        if (!in_array($status, ['active', 'paused', 'completed'], true)) {
            throw ValidationException::withMessages([
                'status' => 'The selected account status is invalid.',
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
            'archive' => $this->policy->archive($actor, $account),
            'restore' => $this->policy->restore($actor, $account),
            'viewBalance' => $this->policy->viewBalance($actor, $account),
            default => false,
        };

        if (!$allowed) {
            throw new AuthorizationException(
                'You are not allowed to perform this operation.'
            );
        }
    }
}
