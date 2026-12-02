<?php

namespace App\Models\Club;

use App\Models\Concerns\HasAuditUsers;
use Illuminate\Database\Eloquent\Relations\Pivot;

class ClubPhoneNumber extends Pivot
{
    use HasAuditUsers;

    protected $table = 'club_phone_numbers';

    protected $guarded = [];

    public $incrementing = false;

    public $timestamps = true;

    protected $casts = [
        'is_primary' => 'boolean',
    ];
}
