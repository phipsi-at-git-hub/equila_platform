<?php

declare(strict_types=1);

namespace App\Models\Event;

use App\Models\Concerns\HasAuditUsers;
use App\Models\Identity\User;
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
        'author_user_id',
        'content',
        'deleted_by',
    ];
    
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
            'deleted_at' => 'immutable_datetime',
        ];
    }
    
    /**
     * event
     * 
     * Get the event associated with this comment.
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
     * Get the user who authored this comment.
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
}
