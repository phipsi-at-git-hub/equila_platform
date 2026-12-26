<?php
// app/Models/RidingAccount/RidingAccountOrganizer.php

declare(strict_types=1);

namespace App\Models\RidingAccount;

use App\Models\Concerns\HasAuditUsers;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * RidingAccountOrganizer
 */
class RidingAccountOrganizer extends Model
{
    use HasUuids;
    use HasAuditUsers;

    protected $table = 'riding_account_organizers';

    protected $fillable = [
        'riding_account_id',
        'organizer_type',
        'organizer_id',
    ];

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
     * organizer
     *
     * @return MorphTo
     */
    public function organizer(): MorphTo
    {
        return $this->morphTo();
    }
}
