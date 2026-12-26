<?php
// app/Models/RidingAccountEntry.php

declare(strict_types=1);

namespace App\Models\RidingAccount;

use App\Models\Event\Event;
use App\Models\Identity\User;
use App\Models\RidingAccount\RidingAccountLotConsumption;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

/**
 * RidingAccountEntry
 */
class RidingAccountEntry extends Model
{
    use HasUuids;

    protected $table = 'riding_account_entries';

    public $timestamps = false;

    protected $fillable = [
        'riding_account_id',
        'sequence_number',
        'direction',
        'amount',
        'balance_after',
        'multiplier',
        'type',
        'comment',
        'event_id',
        'reversal_of_entry_id',
        'created_by',
    ];

    /**
     * casts
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'sequence_number' => 'integer',
            'amount' => 'decimal:4',
            'balance_after' => 'decimal:4',
            'multiplier' => 'decimal:6',
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * booted
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Riding account entries are immutable.');
        });

        static::deleting(function (): never {
            throw new LogicException('Riding account entries cannot be deleted.');
        });
    }

    /**
     * ridingAccount
     *
     * @return BelongsTo
     */
    public function ridingAccount(): BelongsTo
    {
        return $this->belongsTo(RidingAccount::class, 'riding_account_id');
    }

    /**
     * event
     *
     * @return BelongsTo
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    /**
     * creator
     *
     * @return BelongsTo
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * reversalOf
     *
     * @return BelongsTo
     */
    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_entry_id');
    }

    /**
     * reversals
     *
     * @return HasMany
     */
    public function reversals(): HasMany
    {
        return $this->hasMany(self::class, 'reversal_of_entry_id');
    }

    /**
     * creditLot
     *
     * @return HasOne
     */
    public function creditLot(): HasOne
    {
        return $this->HasOne(RidingAccountCreditLot::class, 'entry_id');
    }

    /**
     * lotConsumptions
     *
     * @return HasMany
     */
    public function lotConsumptions(): HasMany
    {
        return $this->hasMany(RidingAccountLotConsumption::class, 'entry_id');
    }
}
