<?php
// app/Models/Event/EventPermission.php

namespace App\Models\Event;

use App\Models\Concerns\HasAuditUsers;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * EventPermission
 */
class EventPermission extends Model
{
    use HasUuids;
    use HasAuditUsers;

    protected $table = 'event_permissions';

    protected $primaryKey = 'uuid';

    protected $fillable = [
        'event_uuid',
        'grantee_type',
        'grantee_uuid',
        'permission',
        'status',
        'source',
    ];

    /*
    |--------------------------------------------------------------------------
    | Constants
    |--------------------------------------------------------------------------
    */

    public const GRANTEE_USER = 'user';
    public const GRANTEE_PERSON = 'person';
    public const GRANTEE_CLUB = 'club';
    public const GRANTEE_STABLE = 'stable';
    public const GRANTEE_HORSE = 'horse';

    public const PERMISSION_OWNER = 'owner';
    public const PERMISSION_READ = 'read';
    public const PERMISSION_WRITE = 'write';
    public const PERMISSION_DELETE = 'delete';
    public const PERMISSION_MANAGE = 'manage';
    public const PERMISSION_SHARE = 'share';

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_DENIED = 'denied';

    public const SOURCE_CALENDAR_SNAPSHOT = 'calendar_snapshot';
    public const SOURCE_EXPLICIT = 'explicit';

    /**
     * event
     *
     * Event associated with this permission.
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
