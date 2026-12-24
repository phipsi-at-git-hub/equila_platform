<?php
// app/Models/Identity/UserSetting.php

namespace App\Models\Identity;

use App\Models\Concerns\HasAuditUsers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * UserSetting
 */
class UserSetting extends Model
{
    use HasAuditUsers;

    protected $table = 'user_settings';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'user_id',

        'locale_language',
        'locale_date_format',
        'locale_number_format',

        'preferred_theme',
        'preferred_theme_mode',

        'notification_in_app',
        'notification_email',
        'notification_push',

        'privacy_profile',
        'privacy_profile_data',
        'default_privacy_calendar',
    ];

    /**
     * casts
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'notification_in_app' => 'boolean',
            'notification_email' => 'boolean',
            'notification_push' => 'boolean',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * user
     *
     * User associated with these settings.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
