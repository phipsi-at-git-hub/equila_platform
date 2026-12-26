<?php
// app/Models/RidingAccountCreditLog.php

declare(strict_types=1);

namespace App\Models\RidingAccount;

use App\Models\Concerns\HasAuditUsers;
use App\Models\RidingAccount\RidingAccountLotConsumption;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * RidingAccountCreditLot
 */
class RidingAccountCreditLot extends Model
{
    use HasUuids;
    use HasAuditUsers;

    protected $table = 'riding_account_credit_lots';

    protected $fillable = [
        'riding_account_id',
        'entry_id',
        'original_amount',
        'remaining_amount',
        'expires_at',
        'expired_at',
        'expiration_entry_id',
    ];

    /**
     * casts
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'original_amount' => 'decimal:4',
            'remaining_amount' => 'decimal:4',
            'expires_at' => 'date',
            'expired_at' => 'immutable_datetime',
        ];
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
     * entry
     *
     * @return BelongsTo
     */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(RidingAccountEntry::class, 'entry_id');
    }

    /**
     * expirationEntry
     *
     * @return BelongsTo
     */
    public function expirationEntry(): BelongsTo
    {
        return $this->belongsTo(RidingAccountEntry::class, 'expiration_entry_id');
    }

    /**
     * consumptions
     *
     * @return HasMany
     */
    public function consumptions(): HasMany
    {
        return $this->hasMany(RidingAccountLotConsumption::class, 'credit_lot_id');
    }
}
