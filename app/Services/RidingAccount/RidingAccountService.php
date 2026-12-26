<?php
// app/Services/RidingAccount/RidingAccountService.php

declare(strict_types=1);

namespace App\Services\RidingAccount;

use App\Models\Community\Community;
use App\Models\Identity\User;
use App\Models\People\Person;
use App\Models\RidingAccount\RidingAccount;
use App\Models\RidingAccount\RidingAccountCreditLot;
use App\Models\RidingAccount\RidingAccountCreditType;
use App\Models\RidingAccount\RidingAccountEntry;
use App\Models\RidingAccount\RidingAccountLotConsumption;
use App\Models\RidingAccount\RidingAccountOrganizer;
use App\Models\RidingAccount\RidingAccountParticipant;
use App\Services\Identity\RoleAssignmentService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * RidingAccountService
 */
class RidingAccountService
{
    /**
     * __construct
     *
     * @param RoleAssignmentService $roleAssignmentService
     * @return void
     */
    public function __construct(
        private readonly RoleAssignmentService $roleAssignmentService,
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Account creation and updates
    |--------------------------------------------------------------------------
    */
    /**
     * createAccount
     *
     * @param User $actor
     * @param array $data
     * @return RidingAccount
     */
    public function createAccount(User $actor, array $data): RidingAccount
    {
        return DB::transaction(function () use ($actor, $data): RidingAccount {
            $creditType = RidingAccountCreditType::query()
                ->whereKey($data['credit_type_id'] ?? null)
                ->where('is_active', true)
                ->first();

            if (!$creditType) {
                throw ValidationException::withMessages([
                    'credit_type_id' => 'The selected credit type is invalid or inactive.',
                ]);
            }

            $beneficiary = Person::query()
                ->find($data['beneficiary_person_id'] ?? null);

            if (!$beneficiary) {
                throw ValidationException::withMessages([
                    'beneficiary_person_id' => 'The selected beneficiary does not exist.',
                ]);
            }

            $ownerType = $data['owner_type'] ?? 'user';
            $ownerId = $data['owner_id'] ?? $actor->getKey();

            $this->validateMorphTarget($ownerType, $ownerId, 'owner');

            if (!$this->canActForOwner($actor, $ownerType, $ownerId)) {
                $this->deny();
            }

            $account = RidingAccount::query()->create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'owner_type' => $ownerType,
                'owner_id' => $ownerId,
                'beneficiary_person_id' => $beneficiary->getKey(),
                'credit_type_id' => $creditType->getKey(),
                'balance' => '0.0000',
                'expires_at' => $data['expires_at'] ?? null,
                'status' => 'active',
                'visibility' => $data['visibility'] ?? 'balance',
            ]);

            foreach ($data['organizers'] ?? [] as $organizer) {
                $this->validateMorphTarget(
                    $organizer['type'],
                    $organizer['id'],
                    'organizer'
                );

                $account->organizers()->create([
                    'organizer_type' => $organizer['type'],
                    'organizer_id' => $organizer['id'],
                ]);
            }

            foreach ($data['participants'] ?? [] as $participant) {
                $this->validateMorphTarget(
                    $participant['type'],
                    $participant['id'],
                    'participant'
                );

                $this->createParticipant($account, $participant);
            }

            return $account->fresh([
                'creditType',
                'beneficiary',
                'organizers',
                'participants',
            ]);
        });
    }

    /**
     * updateAccount
     * 
     * Updates account metadata only.
     *
     * credit_type_id, owner_type, owner_id and beneficiary_person_id
     * are intentionally not mutable through this method.
     *
     * @param User $actor
     * @param string $accountId
     * @param array $data
     * @return RidingAccount
     */
    public function updateAccount(
        User $actor,
        string $accountId,
        array $data
    ): RidingAccount {
        return DB::transaction(function () use ($actor, $accountId, $data): RidingAccount {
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
                'beneficiary',
                'organizers',
                'participants',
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
    public function pauseAccount(User $actor, string $accountId): RidingAccount
    {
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
    public function activateAccount(User $actor, string $accountId): RidingAccount
    {
        return $this->updateAccount($actor, $accountId, [
            'status' => 'active',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Organizers and participants
    |--------------------------------------------------------------------------
    */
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
        string $id
    ): RidingAccountOrganizer {
        return DB::transaction(function () use ($actor, $accountId, $type, $id) {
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
        string $organizerId
    ): void {
        DB::transaction(function () use ($actor, $accountId, $organizerId): void {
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
        array $data
    ): RidingAccountParticipant {
        return DB::transaction(function () use ($actor, $accountId, $data) {
            $account = $this->lockAccount($accountId);

            $this->authorize($actor, $account, 'manage_participants');

            $this->validateMorphTarget(
                $data['type'],
                $data['id'],
                'participant'
            );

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
        array $data
    ): RidingAccountParticipant {
        return DB::transaction(function () use (
            $actor,
            $accountId,
            $participantId,
            $data
        ) {
            $account = $this->lockAccount($accountId);

            $this->authorize($actor, $account, 'manage_participants');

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
        string $participantId
    ): void {
        DB::transaction(function () use ($actor, $accountId, $participantId): void {
            $account = $this->lockAccount($accountId);

            $this->authorize($actor, $account, 'manage_participants');

            $account->participants()
                ->whereKey($participantId)
                ->delete();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Credits
    |--------------------------------------------------------------------------
    */
    /**
     * addCredit
     * 
     * Creates a credit entry and its corresponding credit lot.
     *
     * amount is the final amount booked to the account.
     * multiplier is informational and records the factor applied upstream.
     *
     * @param User $actor
     * @param string $accountId
     * @param string|int|float $amount
     * @param ?string $comment
     * @param ?string $expiresAt
     * @param ?string $type
     * @param ?string $eventId
     * @param string|int|float|null $multiplier
     * @return RidingAccountEntry
     */
    public function addCredit(
        User $actor,
        string $accountId,
        string|int|float $amount,
        ?string $comment = null,
        ?string $expiresAt = null,
        ?string $type = 'top_up',
        ?string $eventId = null,
        string|int|float|null $multiplier = null,
    ): RidingAccountEntry {
        $amountUnits = $this->toUnits($amount);

        if ($amountUnits <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'The credit amount must be greater than zero.',
            ]);
        }

        return DB::transaction(function () use (
            $actor,
            $accountId,
            $amountUnits,
            $comment,
            $expiresAt,
            $type,
            $eventId,
            $multiplier
        ): RidingAccountEntry {
            $account = $this->lockAccount($accountId);

            $this->authorize($actor, $account, 'credit');
            $this->assertAccountCanBook($account);

            $creditType = $account->creditType()->firstOrFail();

            $multiplierValue = null;

            if ($multiplier !== null) {
                if (!$creditType->multiplier_allowed) {
                    throw ValidationException::withMessages([
                        'multiplier' => 'Multipliers are not allowed for this credit type.',
                    ]);
                }

                $multiplierValue = $this->normalizeMultiplier($multiplier);
            }

            $expirationDate = $expiresAt
                ? CarbonImmutable::parse($expiresAt)->toDateString()
                : null;

            $balanceUnits = $this->toUnits($account->balance);
            $newBalanceUnits = $balanceUnits + $amountUnits;

            $entry = $this->createEntry(
                account: $account,
                actor: $actor,
                direction: 'credit',
                amountUnits: $amountUnits,
                balanceAfterUnits: $newBalanceUnits,
                type: $type,
                comment: $comment,
                eventId: $eventId,
                multiplier: $multiplierValue,
            );

            $account->balance = $this->fromUnits($newBalanceUnits);
            $account->save();

            $account->creditLots()->create([
                'entry_id' => $entry->getKey(),
                'original_amount' => $this->fromUnits($amountUnits),
                'remaining_amount' => $this->fromUnits($amountUnits),
                'expires_at' => $expirationDate,
            ]);

            return $entry->fresh([
                'creditLot',
                'ridingAccount',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Debits and FEFO consumption
    |--------------------------------------------------------------------------
    */
    /**
     * addDebit
     *
     * @param User $actor
     * @param string $accountId
     * @param string|int|float $amount
     * @param ?string $comment
     * @param ?string $type
     * @param ?string $eventId
     * @return RidingAccountEntry
     */
    public function addDebit(
        User $actor,
        string $accountId,
        string|int|float $amount,
        ?string $comment = null,
        ?string $type = 'debit',
        ?string $eventId = null,
    ): RidingAccountEntry {
        $amountUnits = $this->toUnits($amount);

        if ($amountUnits <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'The debit amount must be greater than zero.',
            ]);
        }

        return DB::transaction(function () use (
            $actor,
            $accountId,
            $amountUnits,
            $comment,
            $type,
            $eventId
        ): RidingAccountEntry {
            $account = $this->lockAccount($accountId);

            $this->authorize($actor, $account, 'debit');
            $this->assertAccountCanBook($account);

            /*
             * Expire old lots first, so expired credit cannot be consumed.
             */
            $this->expireLotsForLockedAccount($actor, $account);

            $lots = $account->creditLots()
                ->where('remaining_amount', '>', 0)
                ->whereNull('expired_at')
                ->where(function (Builder $query): void {
                    $query->whereNull('expires_at')
                        ->orWhereDate('expires_at', '>=', today());
                })
                ->orderByRaw('expires_at IS NULL ASC')
                ->orderBy('expires_at')
                ->orderBy('created_at')
                ->lockForUpdate()
                ->get();

            $balanceUnits = $this->toUnits($account->balance);
            $newBalanceUnits = $balanceUnits - $amountUnits;

            $entry = $this->createEntry(
                account: $account,
                actor: $actor,
                direction: 'debit',
                amountUnits: $amountUnits,
                balanceAfterUnits: $newBalanceUnits,
                type: $type,
                comment: $comment,
                eventId: $eventId,
            );

            $remainingToConsume = $amountUnits;

            foreach ($lots as $lot) {
                if ($remainingToConsume <= 0) {
                    break;
                }

                $lotRemainingUnits = $this->toUnits($lot->remaining_amount);
                $consumedUnits = min($lotRemainingUnits, $remainingToConsume);

                if ($consumedUnits <= 0) {
                    continue;
                }

                $lot->remaining_amount = $this->fromUnits(
                    $lotRemainingUnits - $consumedUnits
                );

                $lot->save();

                RidingAccountLotConsumption::query()->create([
                    'entry_id' => $entry->getKey(),
                    'credit_lot_id' => $lot->getKey(),
                    'amount' => $this->fromUnits($consumedUnits),
                    'created_by' => $actor->getKey(),
                ]);

                $remainingToConsume -= $consumedUnits;
            }

            /*
             * Any uncovered amount remains as a negative account balance.
             */
            $account->balance = $this->fromUnits($newBalanceUnits);
            $account->save();

            return $entry->fresh([
                'lotConsumptions.creditLot',
                'ridingAccount',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Reversal of unspent credits
    |--------------------------------------------------------------------------
    */
    /**
     * reverseUnspentCredit
     * 
     * Reverses only the still-unspent remainder of a credit lot.
     *
     * Already consumed portions cannot be reversed through this method.
     *
     * @param User $actor
     * @param string $accountId
     * @param string $creditEntryId
     * @param ?string $comment
     * @return RidingAccountEntry
     */
    public function reverseUnspentCredit(
        User $actor,
        string $accountId,
        string $creditEntryId,
        ?string $comment = null,
    ): RidingAccountEntry {
        return DB::transaction(function () use (
            $actor,
            $accountId,
            $creditEntryId,
            $comment
        ): RidingAccountEntry {
            $account = $this->lockAccount($accountId);

            $this->authorize($actor, $account, 'credit');
            $this->assertAccountCanBook($account);

            $originalEntry = $account->entries()
                ->whereKey($creditEntryId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($originalEntry->direction !== 'credit') {
                throw ValidationException::withMessages([
                    'entry' => 'Only credit entries can be reversed by this operation.',
                ]);
            }

            if ($originalEntry->reversals()->exists()) {
                throw ValidationException::withMessages([
                    'entry' => 'This credit entry has already been reversed.',
                ]);
            }

            $lot = $account->creditLots()
                ->where('entry_id', $originalEntry->getKey())
                ->lockForUpdate()
                ->first();

            if (!$lot) {
                throw ValidationException::withMessages([
                    'entry' => 'The credit entry has no corresponding credit lot.',
                ]);
            }

            $remainingUnits = $this->toUnits($lot->remaining_amount);

            if ($remainingUnits <= 0) {
                throw ValidationException::withMessages([
                    'entry' => 'There is no unspent credit left to reverse.',
                ]);
            }

            $balanceUnits = $this->toUnits($account->balance);
            $newBalanceUnits = $balanceUnits - $remainingUnits;

            $reversal = $this->createEntry(
                account: $account,
                actor: $actor,
                direction: 'debit',
                amountUnits: $remainingUnits,
                balanceAfterUnits: $newBalanceUnits,
                type: 'credit_reversal',
                comment: $comment,
                reversalOfEntryId: $originalEntry->getKey(),
            );

            RidingAccountLotConsumption::query()->create([
                'entry_id' => $reversal->getKey(),
                'credit_lot_id' => $lot->getKey(),
                'amount' => $this->fromUnits($remainingUnits),
                'created_by' => $actor->getKey(),
            ]);

            $lot->remaining_amount = '0.0000';
            $lot->save();

            $account->balance = $this->fromUnits($newBalanceUnits);
            $account->save();

            return $reversal->fresh([
                'reversalOf',
                'lotConsumptions.creditLot',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Credit expiration
    |--------------------------------------------------------------------------
    */
    /**
     * expireCreditLots
     * 
     * Expires every due credit lot for an account.
     *
     * The actor is explicit because ledger entries require created_by.
     *
     * @param User $actor
     * @param string $accountId
     * @return array
     */
    public function expireCreditLots(
        User $actor,
        string $accountId,
    ): array {
        return DB::transaction(function () use ($actor, $accountId): array {
            $account = $this->lockAccount($accountId);

            $this->authorize($actor, $account, 'manage');

            return $this->expireLotsForLockedAccount($actor, $account);
        });
    }

    /**
     * expireAllDueCreditLots
     * 
     * Processes all due lots across all accounts.
     *
     * Intended for a scheduled command. The supplied actor must be a real,
     * persistent User used as the audit actor for automated expiry bookings.
     *
     * @param User $actor
     * @return int
     */
    public function expireAllDueCreditLots(User $actor): int
    {
        $accountIds = RidingAccountCreditLot::query()
            ->where('remaining_amount', '>', 0)
            ->whereNull('expired_at')
            ->whereDate('expires_at', '<', today())
            ->distinct()
            ->pluck('riding_account_id');

        $expiredCount = 0;

        foreach ($accountIds as $accountId) {
            $expiredCount += DB::transaction(function () use (
                $actor,
                $accountId
            ): int {
                $account = $this->lockAccount($accountId);

                return count(
                    $this->expireLotsForLockedAccount($actor, $account)
                );
            });
        }

        return $expiredCount;
    }

    /*
    |--------------------------------------------------------------------------
    | Reading and permissions
    |--------------------------------------------------------------------------
    */
    /**
     * getAccountForBalance
     *
     * @param User $actor
     * @param string $accountId
     * @return RidingAccount
     */
    public function getAccountForBalance(User $actor, string $accountId): RidingAccount
    {
        $account = RidingAccount::query()
            ->with(['creditType', 'beneficiary'])
            ->findOrFail($accountId);

        $this->authorize($actor, $account, 'view_balance');

        return $account;
    }

    /**
     * getEntries
     *
     * @param User $actor
     * @param string $accountId
     * @param int $perPage
     * @return void
     */
    public function getEntries(
        User $actor,
        string $accountId,
        int $perPage = 50
    ) {
        $account = RidingAccount::query()->findOrFail($accountId);

        $this->authorize($actor, $account, 'view_entries');

        return $account->entries()
            ->with([
                'creator',
                'event',
                'reversalOf',
                'lotConsumptions.creditLot',
            ])
            ->paginate(max(1, min($perPage, 100)));
    }

    /*
    |--------------------------------------------------------------------------
    | Internal booking helpers
    |--------------------------------------------------------------------------
    */
    /**
     * createEntry
     *
     * @param RidingAccount $account
     * @param User $actor
     * @param string $direction
     * @param int $amountUnits
     * @param int $balanceAfterUnits
     * @param ?string $type
     * @param ?string $comment
     * @param ?string $eventId
     * @param ?string $multiplier
     * @param ?string $reversalOfEntryId
     * @return RidingAccountEntry
     */
    private function createEntry(
        RidingAccount $account,
        User $actor,
        string $direction,
        int $amountUnits,
        int $balanceAfterUnits,
        ?string $type,
        ?string $comment,
        ?string $eventId = null,
        ?string $multiplier = null,
        ?string $reversalOfEntryId = null,
    ): RidingAccountEntry {
        $lastSequence = (int) $account->entries()
            ->lockForUpdate()
            ->max('sequence_number');

        return RidingAccountEntry::query()->create([
            'riding_account_id' => $account->getKey(),
            'sequence_number' => $lastSequence + 1,
            'direction' => $direction,
            'amount' => $this->fromUnits($amountUnits),
            'balance_after' => $this->fromUnits($balanceAfterUnits),
            'multiplier' => $multiplier,
            'type' => $type,
            'comment' => $comment,
            'event_id' => $eventId,
            'reversal_of_entry_id' => $reversalOfEntryId,
            'created_by' => $actor->getKey(),
        ]);
    }

    /**
     * expireLotsForLockedAccount
     *
     * @param User $actor
     * @param RidingAccount $account
     * @return array
     */
    private function expireLotsForLockedAccount(
        User $actor,
        RidingAccount $account
    ): array {
        $lots = $account->creditLots()
            ->where('remaining_amount', '>', 0)
            ->whereNull('expired_at')
            ->whereDate('expires_at', '<', today())
            ->orderBy('expires_at')
            ->lockForUpdate()
            ->get();

        $entries = [];

        foreach ($lots as $lot) {
            $remainingUnits = $this->toUnits($lot->remaining_amount);

            if ($remainingUnits <= 0) {
                continue;
            }

            $balanceUnits = $this->toUnits($account->balance);
            $newBalanceUnits = $balanceUnits - $remainingUnits;

            $entry = $this->createEntry(
                account: $account,
                actor: $actor,
                direction: 'debit',
                amountUnits: $remainingUnits,
                balanceAfterUnits: $newBalanceUnits,
                type: 'credit_expiration',
                comment: 'Expiration of unused credit lot.',
            );

            RidingAccountLotConsumption::query()->create([
                'entry_id' => $entry->getKey(),
                'credit_lot_id' => $lot->getKey(),
                'amount' => $this->fromUnits($remainingUnits),
                'created_by' => $actor->getKey(),
            ]);

            $lot->remaining_amount = '0.0000';
            $lot->expired_at = now();
            $lot->expiration_entry_id = $entry->getKey();
            $lot->save();

            $account->balance = $this->fromUnits($newBalanceUnits);
            $account->save();

            $entries[] = $entry;
        }

        return $entries;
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

    /*
    |--------------------------------------------------------------------------
    | Authorization
    |--------------------------------------------------------------------------
    */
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
        string $ability
    ): void {
        if ($actor->isSuperAdmin()) {
            return;
        }

        if ($this->isAccountOwner($actor, $account)) {
            return;
        }

        if ($this->isOrganizer($actor, $account)) {
            return;
        }

        $participant = $account->participants()
            ->where(function (Builder $query) use ($actor): void {
                $query->where(function (Builder $query) use ($actor): void {
                    $query->where('participant_type', 'user')
                        ->where('participant_id', $actor->getKey());
                });
            })
            ->first();

        if (!$participant) {
            $participant = $account->participants()
                ->where('participant_type', 'community')
                ->get()
                ->first(fn (RidingAccountParticipant $row): bool =>
                    $this->isCommunityAdministrator($actor, $row->participant_id)
                );
        }

        if (!$participant) {
            $this->deny();
        }

        $allowed = match ($ability) {
            'view_balance' => in_array(
                $participant->visibility,
                ['balance', 'entries', 'full'],
                true
            ),

            'view_entries' => in_array(
                $participant->visibility,
                ['entries', 'full'],
                true
            ),

            'manage' => $participant->can_manage,

            'credit' => $participant->can_manage || $participant->can_credit,

            'debit' => $participant->can_manage || $participant->can_debit,

            'manage_entries' => $participant->can_manage
                || $participant->can_manage_entries,

            'manage_participants' => $participant->can_manage
                || $participant->can_manage_participants,

            default => false,
        };

        if (!$allowed) {
            $this->deny();
        }
    }

    /**
     * isAccountOwner
     *
     * @param User $actor
     * @param RidingAccount $account
     * @return bool
     */
    private function isAccountOwner(User $actor, RidingAccount $account): bool
    {
        if (
            $account->owner_type === 'user'
            && $account->owner_id === $actor->getKey()
        ) {
            return true;
        }

        return $account->owner_type === 'community'
            && $this->isCommunityAdministrator($actor, $account->owner_id);
    }

    /**
     * isOrganizer
     *
     * @param User $actor
     * @param RidingAccount $account
     * @return bool
     */
    private function isOrganizer(User $actor, RidingAccount $account): bool
    {
        if ($account->organizers()
            ->where('organizer_type', 'user')
            ->where('organizer_id', $actor->getKey())
            ->exists()) {
            return true;
        }

        return $account->organizers()
            ->where('organizer_type', 'community')
            ->get()
            ->contains(fn (RidingAccountOrganizer $organizer): bool =>
                $this->isCommunityAdministrator($actor, $organizer->organizer_id)
            );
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
        string $ownerId
    ): bool {
        if ($actor->isSuperAdmin()) {
            return true;
        }

        if ($ownerType === 'user') {
            return $ownerId === $actor->getKey();
        }

        return $ownerType === 'community'
            && $this->isCommunityAdministrator($actor, $ownerId);
    }

    /**
     * isCommunityAdministrator
     * 
     * Community ownership and organizer permissions are restricted to
     * community administrators, not ordinary community members.
     *
     * @param User $actor
     * @param string $communityId
     * @return bool
     */
    private function isCommunityAdministrator(User $actor, string $communityId): bool
    {
        if ($actor->isSuperAdmin()) {
            return true;
        }

        $community = Community::query()->find($communityId);

        if (!$community) {
            return false;
        }

        return $actor->isAdminForClub($communityId)
            || $actor->isAdminForStable($communityId);
    }

    /**
     * deny
     *
     * @return never
     */
    private function deny(): never
    {
        throw ValidationException::withMessages([
            'authorization' => 'You are not allowed to perform this operation.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------------
    */
    /**
     * validateMorphTarget
     *
     * @param string $type
     * @param string $id
     * @param string $field
     * @return void
     */
    private function validateMorphTarget(
        string $type,
        string $id,
        string $field
    ): void {
        $model = match ($type) {
            'user' => User::class,
            'community' => Community::class,
            default => null,
        };

        if (!$model || !$model::query()->whereKey($id)->exists()) {
            throw ValidationException::withMessages([
                $field => 'The selected entity is invalid.',
            ]);
        }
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
        array $data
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
            'can_manage_entries' => (bool) ($data['can_manage_entries'] ?? false),
            'can_manage_participants' => (bool) ($data['can_manage_participants'] ?? false),
        ]);
    }

    /**
     * assertAccountCanBook
     *
     * @param RidingAccount $account
     * @return void
     */
    private function assertAccountCanBook(RidingAccount $account): void
    {
        if ($account->status !== 'active') {
            throw ValidationException::withMessages([
                'account' => 'Bookings are only possible on active accounts.',
            ]);
        }

        if (
            $account->expires_at !== null
            && $account->expires_at->lt(today())
        ) {
            throw ValidationException::withMessages([
                'account' => 'The riding account has expired.',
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

    /*
    |--------------------------------------------------------------------------
    | Exact decimal arithmetic
    |--------------------------------------------------------------------------
    |
    | Account amounts are represented internally as integer units with
    | four decimal places. This avoids floating-point arithmetic for balances.
    */
    /**
     * toUnits
     *
     * @param string|int|float $value
     * @return int
     */
    private function toUnits(string|int|float $value): int
    {
        $value = trim((string) $value);

        if (!preg_match('/^-?\d+(?:\.\d{1,4})?$/', $value)) {
            throw new InvalidArgumentException(
                'Values must be decimal numbers with at most four decimal places.'
            );
        }

        $negative = str_starts_with($value, '-');

        if ($negative) {
            $value = substr($value, 1);
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        $units = ((int) $whole * 10000)
            + (int) str_pad($fraction, 4, '0');

        return $negative ? -$units : $units;
    }

    /**
     * fromUnits
     *
     * @param int $units
     * @return string
     */
    private function fromUnits(int $units): string
    {
        $whole = intdiv(abs($units), 10000);
        $fraction = abs($units) % 10000;

        return sprintf(
            '%s%d.%04d',
            $units < 0 ? '-' : '',
            $whole,
            $fraction
        );
    }

    /**
     * normalizeMultiplier
     *
     * @param string|int|float $value
     * @return string
     */
    private function normalizeMultiplier(string|int|float $value): string
    {
        $value = trim((string) $value);

        if (
            !preg_match('/^\d+(?:\.\d{1,6})?$/', $value)
            || (float) $value <= 0
        ) {
            throw ValidationException::withMessages([
                'multiplier' => 'The multiplier must be a positive decimal value with at most six decimal places.',
            ]);
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return $whole . '.' . str_pad($fraction, 6, '0');
    }

}
