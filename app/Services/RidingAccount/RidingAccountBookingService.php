<?php
// app/Services/RidingAccount/RidingAccountBookingService.php

declare(strict_types=1);

namespace App\Services\RidingAccount;

use App\Models\Identity\User;
use App\Models\RidingAccount\RidingAccount;
use App\Models\RidingAccount\RidingAccountCreditLot;
use App\Models\RidingAccount\RidingAccountEntry;
use App\Models\RidingAccount\RidingAccountLotConsumption;
use App\Policies\RidingAccount\RidingAccountPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * RidingAccountBookingService
 */
class RidingAccountBookingService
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

    /*
    |--------------------------------------------------------------------------
    | Credits
    |--------------------------------------------------------------------------
    */
    /**
     * addCredit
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
        return DB::transaction(function () use (
            $actor,
            $accountId,
            $amount,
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

            $amountUnits = $this->toBookingUnits(
                $amount,
                (int) $creditType->decimal_places,
            );

            $multiplierValue = null;

            if ($multiplier !== null) {
                if (!$creditType->multiplier_allowed) {
                    throw ValidationException::withMessages([
                        'multiplier' => 'Multipliers are not allowed for this credit type.',
                    ]);
                }

                $multiplierValue = $this->normalizeMultiplier($multiplier);
            }

            $expirationDate = $expiresAt !== null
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
        return DB::transaction(function () use (
            $actor,
            $accountId,
            $amount,
            $comment,
            $type,
            $eventId
        ): RidingAccountEntry {
            $account = $this->lockAccount($accountId);

            $this->authorize($actor, $account, 'debit');
            $this->assertAccountCanBook($account);

            $creditType = $account->creditType()->firstOrFail();

            $amountUnits = $this->toBookingUnits(
                $amount,
                (int) $creditType->decimal_places,
            );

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
                ->orderBy('id')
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

                $consumedUnits = min(
                    $lotRemainingUnits,
                    $remainingToConsume
                );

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

            if ($lot === null) {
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
                'ridingAccount',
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
     * @param User $actor
     * @param string $accountId
     * @return array
     */
    public function expireCreditLots(
        User $actor,
        string $accountId,
    ): array {
        return DB::transaction(function () use (
            $actor,
            $accountId
        ): array {
            $account = $this->lockAccount($accountId);

            $this->authorize($actor, $account, 'manage');

            return $this->expireLotsForLockedAccount($actor, $account);
        });
    }

    /**
     * expireAllDueCreditLots
     *
     * @param User $actor
     * @return int
     */
    public function expireAllDueCreditLots(User $actor): int
    {
        $accountIds = RidingAccountCreditLot::query()
            ->join(
                'riding_accounts',
                'riding_accounts.id',
                '=',
                'riding_account_credit_lots.riding_account_id'
            )
            ->where('riding_account_credit_lots.remaining_amount', '>', 0)
            ->whereNull('riding_account_credit_lots.expired_at')
            ->whereDate('riding_account_credit_lots.expires_at', '<', today())
            ->whereNull('riding_accounts.archived_at')
            ->distinct()
            ->pluck('riding_account_credit_lots.riding_account_id');

        $expiredCount = 0;

        foreach ($accountIds as $accountId) {
            $expiredCount += DB::transaction(function () use (
                $actor,
                $accountId
            ): int {
                $account = $this->lockAccount($accountId);

                if ($account->archived_at !== null) {
                    return 0;
                }

                return count(
                    $this->expireLotsForLockedAccount($actor, $account)
                );
            });
        }

        return $expiredCount;
    }

    /*
    |--------------------------------------------------------------------------
    | Reading
    |--------------------------------------------------------------------------
    */
    /**
     * getAccountTotals
     *
     * Returns the total credited and debited amounts for an account.
     *
     * @param User $actor
     * @param string $accountId
     * @return array
     */
    public function getAccountTotals(
        User $actor,
        string $accountId,
    ): array {
        $account = RidingAccount::query()
            ->findOrFail($accountId);

        $this->authorize($actor, $account, 'viewBalance');

        $totals = $account->entries()
            ->reorder()
            ->selectRaw("
                COALESCE(
                    SUM(CASE WHEN direction = 'credit' THEN amount ELSE 0 END),
                    0
                ) AS total_credited
            ")
            ->selectRaw("
                COALESCE(
                    SUM(CASE WHEN direction = 'debit' THEN amount ELSE 0 END),
                    0
                ) AS total_debited
            ")
            ->first();

        return [
            'total_credited' => $totals->total_credited,
            'total_debited' => $totals->total_debited,
        ];
    }

    /**
     * getAccountForBalance
     *
     * @param User $actor
     * @param string $accountId
     * @return RidingAccount
     */
    public function getAccountForBalance(
        User $actor,
        string $accountId,
    ): RidingAccount {
        $account = RidingAccount::query()
            ->with([
                'creditType',
                'beneficiary.user',
            ])
            ->findOrFail($accountId);

        $this->authorize($actor, $account, 'viewBalance');

        return $account;
    }

    /**
     * getEntries
     *
     * @param User $actor
     * @param string $accountId
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getEntries(
        User $actor,
        string $accountId,
        int $perPage = 50,
    ): LengthAwarePaginator {
        $account = RidingAccount::query()->findOrFail($accountId);

        $this->authorize($actor, $account, 'viewEntries');

        return $account->entries()
            ->with([
                'creator',
                'event',
                'reversalOf',
                'lotConsumptions.creditLot',
                'creditLot',
            ])
            ->paginate(max(1, min($perPage, 100)));
    }

    /*
    |--------------------------------------------------------------------------
    | Internal ledger helpers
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
        RidingAccount $account,
    ): array {
        $lots = $account->creditLots()
            ->where('remaining_amount', '>', 0)
            ->whereNull('expired_at')
            ->whereDate('expires_at', '<', today())
            ->orderBy('expires_at')
            ->orderBy('created_at')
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

    /**
     * assertAccountCanBook
     *
     * @param RidingAccount $account
     * @return void
     */
    private function assertAccountCanBook(RidingAccount $account): void
    {
        if ($account->archived_at !== null) {
            throw ValidationException::withMessages([
                'account' => 'Archived accounts cannot receive bookings.',
            ]);
        }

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
            'viewBalance' => $this->policy->viewBalance($actor, $account),
            'viewEntries' => $this->policy->viewEntries($actor, $account),
            'manage' => $this->policy->manage($actor, $account),
            'credit' => $this->policy->credit($actor, $account),
            'debit' => $this->policy->debit($actor, $account),
            default => false,
        };

        if (!$allowed) {
            throw new AuthorizationException(
                'You are not allowed to perform this operation.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Exact decimal arithmetic
    |--------------------------------------------------------------------------
    */
    /**
     * toBookingUnits
     *
     * Converts a booking amount according to the configured precision
     * of the account's credit type. A maximum of two decimal places
     * is permitted regardless of the configured database value.
     *
     * @param string|int|float $value
     * @param int $decimalPlaces
     * @return int
     */
    private function toBookingUnits(
        string|int|float $value,
        int $decimalPlaces,
    ): int {
        if ($decimalPlaces < 0 || $decimalPlaces > 4) {
            throw new InvalidArgumentException(
                'The configured credit type precision must be between zero and four decimal places.'
            );
        }

        $value = trim((string) $value);

        if (!preg_match('/^\d+(?:\.(\d+))?$/', $value, $matches)) {
            throw ValidationException::withMessages([
                'amount' => 'The amount must be a positive decimal number.',
            ]);
        }

        $fraction = $matches[1] ?? '';
        $maximumDecimalPlaces = min($decimalPlaces, 2);

        if (strlen($fraction) > $maximumDecimalPlaces) {
            throw ValidationException::withMessages([
                'amount' => sprintf(
                    'This account allows a maximum of %d decimal places.',
                    $maximumDecimalPlaces,
                ),
            ]);
        }

        $amountUnits = $this->toUnits($value);

        if ($amountUnits <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'The booking amount must be greater than zero.',
            ]);
        }

        return $amountUnits;
    }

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

        [$whole, $fraction] = array_pad(
            explode('.', $value, 2),
            2,
            ''
        );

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
    private function normalizeMultiplier(
        string|int|float $value
    ): string {
        $value = trim((string) $value);

        if (
            !preg_match('/^\d+(?:\.\d{1,6})?$/', $value)
            || (float) $value <= 0
        ) {
            throw ValidationException::withMessages([
                'multiplier' => 'The multiplier must be a positive decimal value with at most six decimal places.',
            ]);
        }

        [$whole, $fraction] = array_pad(
            explode('.', $value, 2),
            2,
            ''
        );

        return $whole . '.' . str_pad($fraction, 6, '0');
    }
}
