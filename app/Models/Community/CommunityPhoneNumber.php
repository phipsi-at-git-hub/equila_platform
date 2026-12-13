<?php
// app/Models/Community/CommunityPhoneNumber.php

declare(strict_types=1);

namespace App\Models\Community;

use Illuminate\Database\Eloquent\Relations\Pivot;

class CommunityPhoneNumber extends Pivot
{
    protected $table = 'community_phone_numbers';

    public $incrementing = false;

    protected $fillable = [
        'community_id',
        'phone_number_id',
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
