<?php
// app/Models/RidingAccount/RidingAccountCreditType.php

declare(strict_types=1);

namespace App\Models\RidingAccount;

use App\Models\Concerns\HasAuditUsers;
use App\Models\RidingAccount\RidingAccount;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * RidingAccountCreditType
 */
class RidingAccountCreditType extends Model
{
    use HasUuids;
    use HasAuditUsers;

    protected $table = 'riding_accounts_credit_types';

    protected $fillable = [
        'code',
        'name',
        'description',
        'symbol',
        'decimal_places',
        'multiplier_allowed',
        'is_active',
    ];

    /**
     * casts
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'decimal_places' => 'integer',
            'multiplier_allowed' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * accounts
     *
     * @return HasMany
     */
    public function accounts(): HasMany
    {
        return $this->hasMany(RidingAccount::class, 'credit_type_id');
    }
}
