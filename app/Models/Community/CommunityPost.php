<?php

declare(strict_types=1);

namespace App\Models\Community;

use App\Models\Community\Community;
use App\Models\Community\CommunityGroup;
use App\Models\Community\CommunityPostComment;
use App\Models\Community\CommunityPostReaction;
use App\Models\Identity\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * CommunityPost
 */
class CommunityPost extends Model
{
    use HasUuids;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_HIDDEN = 'hidden';
    public const STATUS_DELETED = 'deleted';

    protected $table = 'community_posts';

    protected $fillable = [
        'community_id',
        'group_id',
        'author_user_id',
        'title',
        'content',
        'status',
        'created_by',
        'updated_by',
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
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * community
     *
     * @return BelongsTo
     */
    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class, 'community_id');
    }

    /**
     * group
     *
     * @return BelongsTo
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(CommunityGroup::class, 'group_id');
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

    /**
     * comments
     *
     * @return HasMany
     */
    public function comments(): HasMany
    {
        return $this->hasMany(CommunityPostComment::class, 'post_id');
    }

    /**
     * reactions
     *
     * @return HasMany
     */
    public function reactions(): HasMany
    {
        return $this->hasMany(CommunityPostReaction::class, 'post_id');
    }
}
