<?php
// app/Models/Event/EventHorseParticipant.php

namespace App\Models\Event;

use App\Models\Concerns\HasAuditUsers;
use App\Models\Horses\Horse;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * EventHorseParticipant
 */
class EventHorseParticipant extends Model
{
    use HasUuids;
    use HasAuditUsers;

    protected $table = 'event_horse_participants';

    protected $primaryKey = 'id';

    public const UPDATED_AT = null;

    protected $fillable = [
        'event_id',
        'horse_id',
    ];

    /**
     * event
     *
     * Event associated with this participant.
     *
     * @return BelongsTo
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(
            Event::class,
            'event_id',
            'id'
        );
    }

    /**
     * person
     *
     * Person participating in this event.
     *
     * @return BelongsTo
     */
    public function horse(): BelongsTo
    {
        return $this->belongsTo(
            Horse::class,
            'horse_id'
        );
    }

    // The horse relationship will be added once the
    // existing Horse model and its namespace are established.
}
