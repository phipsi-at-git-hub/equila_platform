<?php
// app/Models/Calendar/CalendarPermission.php

declare(strict_types=1);

namespace App\Models\Calendar;

use App\Models\Concerns\HasAuditUsers;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * CalendarPermission
 */
class CalendarPermission extends Model
{
    use HasUuids;
    use HasAuditUsers;

    protected $table = 'calendar_permissions';

    protected $primaryKey = 'id';

    protected $fillable = [
        'calendar_id',
        'grantee_type',
        'grantee_id',
        'permission',
        'status',
        'created_by',
        'updated_by',
    ];

    public const GRANTEE_USER = 'user';
    public const GRANTEE_PERSON = 'person';
    public const GRANTEE_HORSE = 'horse';
    public const GRANTEE_COMMUNITY = 'community';

    public const PERMISSION_OWNER = 'owner';
    public const PERMISSION_READ = 'read';
    public const PERMISSION_WRITE = 'write';
    public const PERMISSION_COMMENT = 'comment';
    public const PERMISSION_MANAGE = 'manage';
    public const PERMISSION_SHARE = 'share';

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_DENIED = 'denied';

    /**
     * calendar
     *
     * Calendar associated with this permission.
     *
     * @return BelongsTo
     */
    public function calendar(): BelongsTo
    {
        return $this->belongsTo(Calendar::class, 'calendar_id', 'id');
    }
}
