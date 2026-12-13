<?php
// app/Models/Calendar/Calendar.php

namespace App\Models\Calendar;

use App\Models\Concerns\HasAuditUsers;
use App\Models\Event\Event;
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

    protected $primaryKey = 'id';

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
            'is_main' => 'boolean',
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
            'calendar_id',
            'id'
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
            'calendar_id',
            'id'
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
            Event::class,
            'calendar_id',
            'id'
        );
    }
}
