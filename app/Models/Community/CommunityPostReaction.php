<?php
// app/Models/Community/CommunityPostReaction.php

declare(strict_types=1);

namespace App\Models\Community;

use App\Models\Identity\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * CommunityPostReaction
 */
class CommunityPostReaction extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $table = 'community_post_reactions';

    protected $fillable = [
        'post_id',
        'user_id',
        'reaction',
    ];

    /**
     * casts
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * post
     *
     * @return BelongsTo
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(CommunityPost::class, 'post_id');
    }

    /**
     * user
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
