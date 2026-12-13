<?php
// app/Models/Community/CommunityEmail.php

declare(strict_types=1);

namespace App\Models\Community;

use Illuminate\Database\Eloquent\Relations\Pivot;

class CommunityEmail extends Pivot
{
    protected $table = 'community_emails';

    public $incrementing = false;

    protected $fillable = [
        'community_id',
        'email_id',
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
