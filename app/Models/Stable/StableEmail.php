<?php

namespace App\Models\Stable;

use App\Models\Concerns\HasAuditUsers;
use Illuminate\Database\Eloquent\Relations\Pivot;

class StableEmail extends Pivot
{
    use HasAuditUsers;

    protected $table = 'stable_emails';

    protected $guarded = [];

    public $incrementing = false;

    public $timestamps = true;

    protected $casts = [
        'is_primary' => 'boolean',
    ];
}
