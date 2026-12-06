<?php
// app/Models/Calendar/Calendar.php

namespace App\Models\Calendar;

use App\Models\Concerns\HasAuditUsers;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Calendar
 */
class Calendar extends Model
{
    use HasUuids;
    use HasAuditUsers;

    protected $table = 'calendars';

    protected $primaryKey = 'uuid';

    protected $fillable = [
        'name',
        'description',
        'visibility',
        'comments_enabled',
    ];

    /**
     * casts
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'comments_enabled' => 'boolean',
        ];
    }

    /**
     * permissions
     *
     * Permissions assigned to this calendar.
     *
     * @return HasMany
     */
    public function permissions(): HasMany
    {
        return $this->hasMany(
            CalendarPermission::class,
            'calendar_uuid',
            'uuid'
        );
    }

    /**
     * ownerPermission
     *
     * Owner permission assigned to this calendar.
     *
     * @return HasOne
     */
    public function ownerPermission(): HasOne
    {
        return $this->hasOne(
            CalendarPermission::class,
            'calendar_uuid',
            'uuid'
        )->where('permission', CalendarPermission::PERMISSION_OWNER);
    }

    /**
     * events
     *
     * Events originally created in this calendar.
     *
     * @return HasMany
     */
    public function events(): HasMany
    {
        return $this->hasMany(
            \App\Models\Event\Event::class,
            'source_calendar_uuid',
            'uuid'
        );
    }

    /**
     * eventReferences
     *
     * References to events originating from other calendars.
     *
     * @return HasMany
     */
    public function eventReferences(): HasMany
    {
        return $this->hasMany(
            CalendarEventReference::class,
            'calendar_uuid',
            'uuid'
        );
    }
}
