<?php
// app/Models/Event/EventComment.php

namespace App\Models\Event;

use App\Models\Concerns\HasAuditUsers;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * EventComment
 */
class EventComment extends Model
{
    use HasUuids;
    use HasAuditUsers;
    use SoftDeletes;

    protected $table = 'event_comments';

    protected $primaryKey = 'uuid';

    protected $fillable = [
        'event_uuid',
        'author_person_uuid',
        'content',
        'deleted_by',
    ];

    /**
     * casts
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'deleted_at' => 'immutable_datetime',
        ];
    }

    /**
     * event
     *
     * Event associated with this comment.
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
     * author
     *
     * Person who authored this comment.
     *
     * @return BelongsTo
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(
            \App\Models\People\Person::class,
            'author_person_uuid'
        );
    }
}
