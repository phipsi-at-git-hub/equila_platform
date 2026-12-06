<?php
// app/Models/Event/EventComment.php

namespace App\Models\Event;

use App\Models\Concerns\HasAuditUsers;
use App\Models\People\Person;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * EventComment
 */
class EventComment extends Model
{
    use HasUuids;
    use HasAuditUsers;
    use SoftDeletes;

    protected $table = 'event_comments';

    protected $primaryKey = 'id';

    protected $fillable = [
        'event_id',
        'author_person_id',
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
            'event_id',
            'id'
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
            Person::class,
            'author_person_id'
        );
    }
}
