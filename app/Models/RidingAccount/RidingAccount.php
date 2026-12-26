<?php
// app/Models/RidingAccount/RidingAccount.php

declare(strict_types=1);

namespace App\Models\RidingAccount;

use App\Models\Concerns\HasAuditUsers;
use App\Models\People\Person;
use App\Models\RidingAccount\RidingAccountCreditLot;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class RidingAccount extends Model
{
    use HasUuids;
    use HasAuditUsers;

    protected $table = 'riding_accounts';

    protected $fillable = [
        'name',
        'description',
        'owner_type',
        'owner_id',
        'beneficiary_person_id',
        'balance',
        'credit_type_id', 
        'expires_at',
        'status',
        'visibility',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'decimal:4',
            'expires_at' => 'date',
        ];
    }

    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    public function beneficiary(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'beneficiary_person_id');
    }

    public function creditType(): BelongsTo
    {
        return $this->belongsTo(RidingAccountCreditType::class, 'credit_type_id');
    }

    public function organizers(): HasMany
    {
        return $this->hasMany(RidingAccountOrganizer::class, 'riding_account_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(RidingAccountParticipant::class, 'riding_account_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(RidingAccountEntry::class, 'riding_account_id')
            ->orderByDesc('sequence_number');
    }

    public function creditLots(): HasMany
    {
        return $this->hasMany(RidingAccountCreditLot::class, 'riding_account_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
