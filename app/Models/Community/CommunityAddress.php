<?php
// app/Models/Community/CommunityAddress.php

declare(strict_types=1);

namespace App\Models\Community;

use Illuminate\Database\Eloquent\Relations\Pivot;

class CommunityAddress extends Pivot
{
    protected $table = 'community_addresses';

    public $incrementing = false;

    protected $fillable = [
        'community_id',
        'address_id',
        'is_primary',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
        ];
    }
}
