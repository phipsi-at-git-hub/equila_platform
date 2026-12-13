<?php
// app/Models/Community/CommunityPostComment.php

declare(strict_types=1);

namespace App\Models\Community;

use App\Models\Identity\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * CommunityPostComment
 */
class CommunityPostComment extends Model
{
    use HasUuids;
    use SoftDeletes;

    public const UPDATED_AT = null;

    protected $table = 'community_post_comments';

    protected $fillable = [
        'post_id',
        'author_user_id',
        'content',
        'created_by',
        'deleted_by',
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
            'deleted_at' => 'immutable_datetime',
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
     * author
     *
     * @return BelongsTo
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }
}
