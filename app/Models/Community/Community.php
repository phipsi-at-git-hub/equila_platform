<?php
// app/Models/Community/Community.php

declare(strict_types=1);

namespace App\Models\Community;

use App\Models\Contact\Address;
use App\Models\Contact\Email;
use App\Models\Contact\PhoneNumber;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Community
 */
class Community extends Model
{
    use HasUuids;

    public const TYPE_COMMUNITY = 'community';
    public const TYPE_CLUB = 'club';
    public const TYPE_STABLE = 'stable';

    public const VISIBILITY_PRIVATE = 'private';
    public const VISIBILITY_PROTECTED = 'protected';
    public const VISIBILITY_PUBLIC = 'public';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_MERGED = 'merged';
    public const STATUS_ARCHIVED = 'archived';

    protected $table = 'communities';

    protected $fillable = [
        'type',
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
     * addresses
     *
     * @return BelongsToMany
     */
    public function addresses(): BelongsToMany
    {
        return $this->belongsToMany(
            Address::class,
            'community_addresses',
            'community_id',
            'address_id'
        )
            ->withPivot(['is_primary', 'created_by', 'updated_by'])
            ->withTimestamps();
    }

    /**
     * emails
     *
     * @return BelongsToMany
     */
    public function emails(): BelongsToMany
    {
        return $this->belongsToMany(
            Email::class,
            'community_emails',
            'community_id',
            'email_id'
        )
            ->withPivot(['is_primary', 'created_by', 'updated_by'])
            ->withTimestamps();
    }

    /**
     * phoneNumbers
     *
     * @return BelongsToMany
     */
    public function phoneNumbers(): BelongsToMany
    {
        return $this->belongsToMany(
            PhoneNumber::class,
            'community_phone_numbers',
            'community_id',
            'phone_number_id'
        )
            ->withPivot(['is_primary', 'created_by', 'updated_by'])
            ->withTimestamps();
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
