<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->string('key')->unique();
            $table->text('value');

            $table->foreignUuid('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('updated_at')->useCurrent();
        });

        /*
        |--------------------------------------------------------------------------
        | Debug Mode
        |--------------------------------------------------------------------------
        */

        DB::statement("
            ALTER TABLE system_settings
            ADD CONSTRAINT system_settings_debug_mode_check
            CHECK (
                key <> 'debug_mode'
                OR value IN ('off', 'partial', 'full')
            )
        ");

        /*
        |--------------------------------------------------------------------------
        | Locale Settings
        |--------------------------------------------------------------------------
        */

        DB::statement("
            ALTER TABLE system_settings
            ADD CONSTRAINT system_settings_default_locale_language_check
            CHECK (
                key <> 'default_locale_language'
                OR value IN ('de-DE', 'en-US')
            )
        ");

        DB::statement("
            ALTER TABLE system_settings
            ADD CONSTRAINT system_settings_default_locale_date_format_check
            CHECK (
                key <> 'default_locale_date_format'
                OR value IN ('de-DE', 'en-US')
            )
        ");

        DB::statement("
            ALTER TABLE system_settings
            ADD CONSTRAINT system_settings_default_locale_number_format_check
            CHECK (
                key <> 'default_locale_number_format'
                OR value IN ('de-DE', 'en-US')
            )
        ");

        /*
        |--------------------------------------------------------------------------
        | Theme Settings
        |--------------------------------------------------------------------------
        */

        DB::statement("
            ALTER TABLE system_settings
            ADD CONSTRAINT system_settings_default_theme_mode_check
            CHECK (
                key <> 'default_theme_mode'
                OR value IN ('system', 'light', 'dark')
            )
        ");

        /*
        |--------------------------------------------------------------------------
        | Boolean Settings
        |--------------------------------------------------------------------------
        */

        DB::statement("
            ALTER TABLE system_settings
            ADD CONSTRAINT system_settings_boolean_values_check
            CHECK (
                key NOT IN (
                    'system_enabled',
                    'user_registration_enabled',
                    'user_login_enabled',
                    'default_notification_in_app',
                    'default_notification_email',
                    'default_notification_push'
                )
                OR value IN ('true', 'false')
            )
        ");

        /*
        |--------------------------------------------------------------------------
        | Privacy Settings
        |--------------------------------------------------------------------------
        */

        DB::statement("
            ALTER TABLE system_settings
            ADD CONSTRAINT system_settings_default_privacy_profile_check
            CHECK (
                key <> 'default_privacy_profile'
                OR value IN ('public', 'protected', 'private')
            )
        ");

        DB::statement("
            ALTER TABLE system_settings
            ADD CONSTRAINT system_settings_default_privacy_profile_data_check
            CHECK (
                key <> 'default_privacy_profile_data'
                OR value IN ('public', 'protected', 'private')
            )
        ");

        DB::statement("
            ALTER TABLE system_settings
            ADD CONSTRAINT system_settings_default_privacy_calendar_check
            CHECK (
                key <> 'default_privacy_calendar'
                OR value IN ('public', 'protected', 'private')
            )
        ");

        /*
        |--------------------------------------------------------------------------
        | Default System Settings
        |--------------------------------------------------------------------------
        */

        DB::table('system_settings')->insert([
            [
                'id' => '5c5499e8-4ed3-4e38-a689-c2e401920136',
                'key' => 'default_locale_language',
                'value' => 'de-DE',
            ],
            [
                'id' => '3eaf62de-b88a-41fa-b674-30d077885a72',
                'key' => 'default_locale_date_format',
                'value' => 'de-DE',
            ],
            [
                'id' => 'd37984de-ad34-4c20-9e36-14e2e9f28fc4',
                'key' => 'default_locale_number_format',
                'value' => 'de-DE',
            ],
            [
                'id' => '4d2115ff-2d76-4313-8756-194daeb5b10b',
                'key' => 'debug_mode',
                'value' => 'off',
            ],
            [
                'id' => '62e1b9f8-700c-45bf-b8a5-a34e0cab701f',
                'key' => 'system_enabled',
                'value' => 'true',
            ],
            [
                'id' => 'f2b84a91-8d0d-4c39-9b9b-0e7f2a4c1d01',
                'key' => 'user_registration_enabled',
                'value' => 'true',
            ],
            [
                'id' => 'f2b84a91-8d0d-4c39-9b9b-0e7f2a4c1d02',
                'key' => 'user_login_enabled',
                'value' => 'true',
            ],
            [
                'id' => 'f2b84a91-8d0d-4c39-9b9b-0e7f2a4c1d03',
                'key' => 'default_theme',
                'value' => 'meadow',
            ],
            [
                'id' => 'f2b84a91-8d0d-4c39-9b9b-0e7f2a4c1d04',
                'key' => 'default_theme_mode',
                'value' => 'system',
            ],
            [
                'id' => 'f2b84a91-8d0d-4c39-9b9b-0e7f2a4c1d05',
                'key' => 'default_notification_in_app',
                'value' => 'true',
            ],
            [
                'id' => 'f2b84a91-8d0d-4c39-9b9b-0e7f2a4c1d06',
                'key' => 'default_notification_email',
                'value' => 'false',
            ],
            [
                'id' => 'f2b84a91-8d0d-4c39-9b9b-0e7f2a4c1d07',
                'key' => 'default_notification_push',
                'value' => 'false',
            ],
            [
                'id' => 'f2b84a91-8d0d-4c39-9b9b-0e7f2a4c1d08',
                'key' => 'default_privacy_profile',
                'value' => 'protected',
            ],
            [
                'id' => 'f2b84a91-8d0d-4c39-9b9b-0e7f2a4c1d09',
                'key' => 'default_privacy_profile_data',
                'value' => 'private',
            ],
            [
                'id' => 'f2b84a91-8d0d-4c39-9b9b-0e7f2a4c1d10',
                'key' => 'default_privacy_calendar',
                'value' => 'private',
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
    }
};
