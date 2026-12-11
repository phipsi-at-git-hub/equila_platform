<?php

declare(strict_types=1);

namespace App\Models\Event;

use App\Models\Calendar\Calendar;
use App\Models\Calendar\CalendarEventReference;
use App\Models\Concerns\HasAuditUsers;
use App\Models\Event\EventPermission;
use App\Models\Identity\User;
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

    protected $primaryKey = 'id';

    protected $fillable = [
        'title',
        'description',
        'start_at',
        'end_at',
        'location',
        'author_user_id',
        'source_calendar_id',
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
     * Get the model attribute casts.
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
     * Get the user who authored this event.
     *
     * @return BelongsTo
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'author_user_id',
            'id'
        );
    }

    /**
     * Get the calendar in which this event was originally created.
     */
    public function sourceCalendar(): BelongsTo
    {
        return $this->belongsTo(
            Calendar::class,
            'source_calendar_id',
            'id'
        );
    }

    /**
     * permissions
     * 
     * Get the permissions assigned to this event.
     *
     * @return HasMany
     */
    public function permissions(): HasMany
    {
        return $this->hasMany(
            EventPermission::class,
            'event_id',
            'id'
        );
    }

    /**
     * ownerPermission
     * 
     * Get the owner permission assigned to this event.
     *
     * @return HasOne
     */
    public function ownerPermission(): HasOne
    {
        return $this->hasOne(
            EventPermission::class,
            'event_id',
            'id'
        )->where('permission', EventPermission::PERMISSION_OWNER);
    }

    /**
     * calendarReferences
     * 
     * Get the calendar references pointing to this event.
     *
     * @return HasMany
     */
    public function calendarReferences(): HasMany
    {
        return $this->hasMany(
            CalendarEventReference::class,
            'event_id',
            'id'
        );
    }
    
    /**
     * personParticipants
     * 
     * Get the persons participating in this event.
     *
     * @return HasMany
     */
    public function personParticipants(): HasMany
    {
        return $this->hasMany(
            EventPersonParticipant::class,
            'event_id',
            'id'
        );
    }
    
    /**
     * horseParticipants
     * 
     * Get the horses participating in this event.
     *
     * @return HasMany
     */
    public function horseParticipants(): HasMany
    {
        return $this->hasMany(
            EventHorseParticipant::class,
            'event_id',
            'id'
        );
    }
    
    /**
     * comments
     * 
     * Get the comments associated with this event.
     *
     * @return HasMany
     */
    public function comments(): HasMany
    {
        return $this->hasMany(
            EventComment::class,
            'event_id',
            'id'
        );
    }
}
