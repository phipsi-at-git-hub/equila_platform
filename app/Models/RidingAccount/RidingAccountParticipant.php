<?php
// app/Models/RidingAccount/RidingAccountParticipant.php

declare(strict_types=1);

namespace App\Models\RidingAccount;

use App\Models\Concerns\HasAuditUsers;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * RidingAccountParticipant
 */
class RidingAccountParticipant extends Model
{
    use HasUuids;
    use HasAuditUsers;

    protected $table = 'riding_account_participants';

    protected $fillable = [
        'riding_account_id',
        'participant_type',
        'participant_id',
        'visibility',
        'can_manage',
        'can_credit',
        'can_debit',
        'can_manage_entries',
        'can_manage_participants',
    ];

    /**
     * casts
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'can_manage' => 'boolean',
            'can_credit' => 'boolean',
            'can_debit' => 'boolean',
            'can_manage_entries' => 'boolean',
            'can_manage_participants' => 'boolean',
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
     * participant
     *
     * @return MorphTo
     */
    public function participant(): MorphTo
    {
        return $this->morphTo();
    }
}
