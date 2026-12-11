<?php

declare(strict_types=1);

namespace App\Models\Community;

use App\Models\Community\CommunityEntity;
use App\Models\Community\CommunityGroup;
use App\Models\Community\CommunityMember;
use App\Models\Community\CommunityPost;
use App\Models\Identity\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Community
 */
class Community extends Model
{
    use HasUuids;

    public const VISIBILITY_PRIVATE = 'private';
    public const VISIBILITY_PROTECTED = 'protected';
    public const VISIBILITY_PUBLIC = 'public';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_MERGED = 'merged';
    public const STATUS_ARCHIVED = 'archived';

    protected $table = 'communities';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'visibility',
        'status',
        'merged_into_id',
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
     * entities
     *
     * @return HasMany
     */
    public function entities(): HasMany
    {
        return $this->hasMany(CommunityEntity::class, 'community_id');
    }

    /**
     * members
     *
     * @return HasMany
     */
    public function members(): HasMany
    {
        return $this->hasMany(CommunityMember::class, 'community_id');
    }

    /**
     * activeMembers
     *
     * @return HasMany
     */
    public function activeMembers(): HasMany
    {
        return $this->members()
            ->where('status', CommunityMember::STATUS_ACTIVE);
    }

    /**
     * groups
     *
     * @return HasMany
     */
    public function groups(): HasMany
    {
        return $this->hasMany(CommunityGroup::class, 'community_id');
    }

    /**
     * posts
     *
     * @return HasMany
     */
    public function posts(): HasMany
    {
        return $this->hasMany(CommunityPost::class, 'community_id');
    }

    /**
     * mergedInto
     *
     * @return BelongsTo
     */
    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(self::class, 'merged_into_id');
    }

    /**
     * mergedCommunities
     *
     * @return HasMany
     */
    public function mergedCommunities(): HasMany
    {
        return $this->hasMany(self::class, 'merged_into_id');
    }
}
