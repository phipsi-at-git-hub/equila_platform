<?php

declare(strict_types=1);

namespace App\Models\Community;

use App\Models\Club\Club;
use App\Models\Community\Community;
use App\Models\Identity\User;
use App\Models\Stable\Stable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * CommunityEntity
 */
class CommunityEntity extends Model
{
    use HasUuids;

    public const TYPE_CLUB = 'club';
    public const TYPE_STABLE = 'stable';

    public const RELATIONSHIP_PRIMARY = 'primary';
    public const RELATIONSHIP_ASSOCIATED = 'associated';

    public const UPDATED_AT = null;

    protected $table = 'community_entities';

    protected $fillable = [
        'community_id',
        'entity_type',
        'entity_id',
        'relationship',
        'created_by',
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
     * community
     *
     * @return BelongsTo
     */
    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class, 'community_id');
    }

    /**
     * club
     *
     * @return BelongsTo
     */
    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class, 'entity_id')
            ->where('entity_type', self::TYPE_CLUB);
    }

    /**
     * stable
     *
     * @return BelongsTo
     */
    public function stable(): BelongsTo
    {
        return $this->belongsTo(Stable::class, 'entity_id')
            ->where('entity_type', self::TYPE_STABLE);
    }
}
