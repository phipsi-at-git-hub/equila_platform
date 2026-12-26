<?php
// app/Models/RidingAccount/RidingAccountLotConsumption.php

declare(strict_types=1);

namespace App\Models\RidingAccount;

use App\Models\Identity\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * RidingAccountLotConsumption
 */
class RidingAccountLotConsumption extends Model
{
    use HasUuids;

    protected $table = 'riding_account_lot_consumptions';

    public $timestamps = false;

    protected $fillable = [
        'entry_id',
        'credit_lot_id',
        'amount',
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
            'amount' => 'decimal:4',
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
            throw new LogicException('Riding account lot consumptions are immutable.');
        });

        static::deleting(function (): never {
            throw new LogicException('Riding account lot consumptions cannot be deleted.');
        });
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
     * creditLot
     *
     * @return BelongsTo
     */
    public function creditLot(): BelongsTo
    {
        return $this->belongsTo(RidingAccountCreditLot::class, 'credit_lot_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
