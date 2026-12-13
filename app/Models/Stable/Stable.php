<?php
// app/Models/Stable/Stable.php

declare(strict_types=1);

namespace App\Models\Stable;

use App\Models\Club\Club;
use App\Models\Community\Community;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stable
 */
class Stable extends Model
{
    protected $table = 'stables';

    protected $primaryKey = 'community_id';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'community_id',
        'club_community_id',
    ];

    /**
     * community
     *
     * @return BelongsTo
     */
    public function community(): BelongsTo
    {
        return $this->belongsTo(
            Community::class,
            'community_id'
        );
    }

    /**
     * club
     *
     * @return BelongsTo
     */
    public function club(): BelongsTo
    {
        return $this->belongsTo(
            Club::class,
            'club_community_id'
        );
    }
}
