<?php
// app/Models/Horses/Horse.php

namespace App\Models\Horses;

use App\Models\Concerns\HasAuditUsers;
use App\Models\Event\EventHorseParticipant;
use App\Models\People\Person;
use App\Models\Stable\Stable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Horse
 */
class Horse extends Model
{
    use HasUuids;
    use HasAuditUsers;

    protected $table = 'horses';

    protected $fillable = [
        'owner_id',
        'stable_id',
        'name',
        'birthdate',
        'gender',
        'breed',
        'mother_name',
        'mother_id',
        'father_name',
        'father_id',
    ];

    /**
     * casts
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'birthdate' => 'date',
        ];
    }

    /**
     * owner
     *
     * Person who owns this horse.
     *
     * @return BelongsTo
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'owner_id');
    }

    /**
     * stable
     * 
     * Stable where the horse is located. 
     *
     * @return BelongsTo
     */
    public function stable(): BelongsTo
    {
        return $this->belongsTo(Stable::class, 'stable_id');
    }

    /**
     * mother
     *
     * Mother of this horse.
     *
     * @return BelongsTo
     */
    public function mother(): BelongsTo
    {
        return $this->belongsTo(
            Horse::class,
            'mother_id'
        );
    }

    /**
     * father
     *
     * Father of this horse.
     *
     * @return BelongsTo
     */
    public function father(): BelongsTo
    {
        return $this->belongsTo(
            Horse::class,
            'father_id'
        );
    }

    /**
     * offspringAsMother
     *
     * Horses for which this horse is recorded as mother.
     *
     * @return HasMany
     */
    public function offspringAsMother(): HasMany
    {
        return $this->hasMany(
            Horse::class,
            'mother_id'
        );
    }

    /**
     * offspringAsFather
     *
     * Horses for which this horse is recorded as father.
     *
     * @return HasMany
     */
    public function offspringAsFather(): HasMany
    {
        return $this->hasMany(
            Horse::class,
            'father_id'
        );
    }

    /**
     * eventParticipants
     *
     * Events in which this horse participates.
     *
     * @return HasMany
     */
    public function eventParticipants(): HasMany
    {
        return $this->hasMany(
            EventHorseParticipant::class
        );
    }
}
