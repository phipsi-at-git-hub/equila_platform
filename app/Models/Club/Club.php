<?php
// app/Models/Club/Club.php

declare(strict_types=1);

namespace App\Models\Club;

use App\Models\Community\Community;
use App\Models\Stable\Stable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Club
 */
class Club extends Community
{
    /**
     * booted
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::addGlobalScope('club', function (Builder $query): void {
            $query->where(
                $query->getModel()->qualifyColumn('type'),
                self::TYPE_CLUB
            );
        });

        static::creating(function (Club $club): void {
            $club->type = self::TYPE_CLUB;
        });
    }

    /**
     * stables
     *
     * @return HasMany
     */
    public function stables(): HasMany
    {
        return $this->hasMany(
            Stable::class,
            'club_community_id',
            'id'
        );
    }
}
