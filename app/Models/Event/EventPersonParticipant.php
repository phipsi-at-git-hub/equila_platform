<?php
// app/Models/Event/EventPersonParticipant.php

namespace App\Models\Event;

use App\Models\Concerns\HasAuditUsers;
use App\Models\People\Person;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * EventPersonParticipant
 */
class EventPersonParticipant extends Model
{
    use HasUuids;
    use HasAuditUsers;

    protected $table = 'event_person_participants';

    protected $primaryKey = 'uuid';

    public const UPDATED_AT = null;

    protected $fillable = [
        'event_uuid',
        'person_uuid',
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
            'event_uuid',
            'uuid'
        );
    }

    /**
     * person
     *
     * Person participating in this event.
     *
     * @return BelongsTo
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(
            Person::class,
            'person_uuid'
        );
    }
}
