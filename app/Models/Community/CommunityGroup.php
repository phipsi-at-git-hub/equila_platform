<?php

declare(strict_types=1);

namespace App\Models\Community;

use App\Models\Community\Community;
use App\Models\Community\CommunityGroupMember;
use App\Models\Community\CommunityPost;
use App\Models\Identity\User;
use App\Models\Stable\Stable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * CommunityGroup
 */
class CommunityGroup extends Model
{
    use HasUuids;

    public const VISIBILITY_PRIVATE = 'private';
    public const VISIBILITY_PROTECTED = 'protected';
    public const VISIBILITY_PUBLIC = 'public';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_ARCHIVED = 'archived';

    protected $table = 'community_groups';

    protected $fillable = [
        'community_id',
        'scope_stable_id',
        'name',
        'slug',
        'description',
        'visibility',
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
     * scopeStable
     *
     * @return BelongsTo
     */
    public function scopeStable(): BelongsTo
    {
        return $this->belongsTo(Stable::class, 'scope_stable_id');
    }

    /**
     * members
     *
     * @return HasMany
     */
    public function members(): HasMany
    {
        return $this->hasMany(CommunityGroupMember::class, 'group_id');
    }

    /**
     * activeMembers
     *
     * @return HasMany
     */
    public function activeMembers(): HasMany
    {
        return $this->members()
            ->where('status', CommunityGroupMember::STATUS_ACTIVE);
    }

    /**
     * posts
     *
     * @return HasMany
     */
    public function posts(): HasMany
    {
        return $this->hasMany(CommunityPost::class, 'group_id');
    }
}
