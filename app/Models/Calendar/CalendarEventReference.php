<?php
// app/Models/Calendar/CalendarEventReference.php

namespace App\Models\Calendar;

use App\Models\Concerns\HasAuditUsers;
use App\Models\Event\Event;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * CalendarEventReference
 */
class CalendarEventReference extends Model
{
    use HasUuids;
    use HasAuditUsers;

    protected $table = 'calendar_event_references';

    protected $primaryKey = 'uuid';

    public const UPDATED_AT = null;

    protected $fillable = [
        'calendar_uuid',
        'event_uuid',
    ];

    /**
     * calendar
     *
     * Calendar in which the event is referenced.
     *
     * @return BelongsTo
     */
    public function calendar(): BelongsTo
    {
        return $this->belongsTo(
            Calendar::class,
            'calendar_uuid',
            'uuid'
        );
    }

    /**
     * event
     *
     * Original event referenced by this calendar.
     *
     * @return BelongsTo
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(
            Event::class,
            'event_uuid',
            'uuid'
        );
    }
}
