<?php
// app/Models/Event/Event.php

namespace App\Models\Event;

use App\Models\Calendar\Calendar;
use App\Models\Concerns\HasAuditUsers;
use App\Models\People\Person;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Event
 */
class Event extends Model
{
    use HasUuids;
    use HasAuditUsers;

    protected $table = 'events';

    protected $primaryKey = 'uuid';

    protected $fillable = [
        'title',
        'description',
        'start_at',
        'end_at',
        'location',
        'author_person_uuid',
        'source_calendar_uuid',
        'visibility',
        'comments_enabled',
    ];

    /*
    |--------------------------------------------------------------------------
    | Constants
    |--------------------------------------------------------------------------
    */

    public const VISIBILITY_PUBLIC = 'public';
    public const VISIBILITY_PROTECTED = 'protected';
    public const VISIBILITY_PRIVATE = 'private';

    /**
     * casts
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'start_at' => 'immutable_datetime',
            'end_at' => 'immutable_datetime',
            'comments_enabled' => 'boolean',
        ];
    }

    /**
     * author
     *
     * Person who authored this event.
     *
     * @return BelongsTo
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(
            Person::class,
            'author_person_uuid'
        );
    }

    /**
     * sourceCalendar
     *
     * Calendar in which this event was originally created.
     *
     * @return BelongsTo
     */
    public function sourceCalendar(): BelongsTo
    {
        return $this->belongsTo(
            Calendar::class,
            'source_calendar_uuid',
            'uuid'
        );
    }

    /**
     * permissions
     *
     * Permissions assigned to this event.
     *
     * @return HasMany
     */
    public function permissions(): HasMany
    {
        return $this->hasMany(
            EventPermission::class,
            'event_uuid',
            'uuid'
        );
    }

    /**
     * ownerPermission
     *
     * Owner permission assigned to this event.
     *
     * @return HasOne
     */
    public function ownerPermission(): HasOne
    {
        return $this->hasOne(
            EventPermission::class,
            'event_uuid',
            'uuid'
        )->where('permission', EventPermission::PERMISSION_OWNER);
    }

    /**
     * calendarReferences
     *
     * Calendar references pointing to this event.
     *
     * @return HasMany
     */
    public function calendarReferences(): HasMany
    {
        return $this->hasMany(
            \App\Models\Calendar\CalendarEventReference::class,
            'event_uuid',
            'uuid'
        );
    }

    /**
     * personParticipants
     *
     * Persons participating in this event.
     *
     * @return HasMany
     */
    public function personParticipants(): HasMany
    {
        return $this->hasMany(
            EventPersonParticipant::class,
            'event_uuid',
            'uuid'
        );
    }

    /**
     * horseParticipants
     *
     * Horses participating in this event.
     *
     * @return HasMany
     */
    public function horseParticipants(): HasMany
    {
        return $this->hasMany(
            EventHorseParticipant::class,
            'event_uuid',
            'uuid'
        );
    }

    /**
     * comments
     *
     * Comments associated with this event.
     *
     * @return HasMany
     */
    public function comments(): HasMany
    {
        return $this->hasMany(
            EventComment::class,
            'event_uuid',
            'uuid'
        );
    }
}
