<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Calendars
        |--------------------------------------------------------------------------
        |
        | A calendar belongs to exactly one entity.
        | Ownership and permissions are stored in calendar_permissions.
        |
        */

        Schema::create('calendars', function (Blueprint $table) {
            $table->uuid('uuid')->primary();

            $table->string('name');
            $table->text('description')->nullable();

            $table->string('visibility', 20)->default('private');
            $table->boolean('comments_enabled')->default(true); 

            $table->uuid('created_by');
            $table->timestamp('created_at');

            $table->uuid('updated_by')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->index('visibility');
            $table->index('created_by');
        });


        /*
        |--------------------------------------------------------------------------
        | Calendar Permissions
        |--------------------------------------------------------------------------
        |
        | Stores owners, subscribers and individual permissions.
        |
        | grantee_type:
        | user, person, club, stable, horse
        |
        | permission:
        | owner, read, write, comment, manage, share
        |
        | status:
        | pending, approved, denied
        |
        | A public calendar subscription is represented by an
        | approved read permission.
        |
        */

        Schema::create('calendar_permissions', function (Blueprint $table) {
            $table->uuid('uuid')->primary();

            $table->uuid('calendar_uuid');

            $table->string('grantee_type', 20);
            $table->uuid('grantee_uuid');

            $table->string('permission', 30);
            $table->string('status', 20)->default('approved');

            $table->uuid('created_by');
            $table->timestamp('created_at');

            $table->uuid('updated_by')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->foreign('calendar_uuid')
                ->references('uuid')
                ->on('calendars')
                ->cascadeOnDelete();

            $table->unique([
                'calendar_uuid',
                'grantee_type',
                'grantee_uuid',
                'permission',
            ], 'calendar_permissions_unique');

            $table->index([
                'grantee_type',
                'grantee_uuid',
                'status',
            ], 'calendar_permissions_grantee_index');

            $table->index([
                'calendar_uuid',
                'status',
            ], 'calendar_permissions_status_index');
        });


        /*
        |--------------------------------------------------------------------------
        | Events
        |--------------------------------------------------------------------------
        |
        | Events are independent objects.
        | source_calendar_uuid identifies their original calendar.
        | Events can exist without a source calendar.
        |
        | Deleting a source calendar deletes its original events.
        | Foreign calendar references are consequently removed as well.
        |
        */

        Schema::create('events', function (Blueprint $table) {
            $table->uuid('uuid')->primary();

            $table->string('title');
            $table->text('description')->nullable();

            $table->timestampTz('start_at');
            $table->timestampTz('end_at');

            $table->text('location')->nullable();

            $table->uuid('author_person_uuid');

            $table->uuid('source_calendar_uuid')->nullable();

            $table->string('visibility', 20)
                ->default('private');

            $table->boolean('comments_enabled')
                ->default(true);

            $table->uuid('created_by');
            $table->timestamp('created_at');

            $table->uuid('updated_by')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->foreign('source_calendar_uuid')
                ->references('uuid')
                ->on('calendars')
                ->cascadeOnDelete();

            $table->index('author_person_uuid');
            $table->index('source_calendar_uuid');
            $table->index('visibility');

            $table->index([
                'start_at',
                'end_at',
            ], 'events_period_index');
        });


        /*
        |--------------------------------------------------------------------------
        | Event Permissions
        |--------------------------------------------------------------------------
        |
        | Individual permissions for events.
        | Permissions are independent of calendar permissions.
        |
        | When an event is created inside a calendar, the current
        | calendar permissions are copied into this table.
        |
        */

        Schema::create('event_permissions', function (Blueprint $table) {
            $table->uuid('uuid')->primary();

            $table->uuid('event_uuid');

            $table->string('grantee_type', 20);
            $table->uuid('grantee_uuid');

            $table->string('permission', 30);
            $table->string('status', 20)->default('approved');
            $table->string('source', 20)->default('explicit');

            $table->uuid('created_by');
            $table->timestamp('created_at');

            $table->uuid('updated_by')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->foreign('event_uuid')
                ->references('uuid')
                ->on('events')
                ->cascadeOnDelete();

            $table->unique([
                'event_uuid',
                'grantee_type',
                'grantee_uuid',
                'permission',
            ], 'event_permissions_unique');

            $table->index([
                'grantee_type',
                'grantee_uuid',
                'status',
            ], 'event_permissions_grantee_index');

            $table->index([
                'event_uuid',
                'status',
            ], 'event_permissions_status_index');
        });


        /*
        |--------------------------------------------------------------------------
        | Calendar Event References
        |--------------------------------------------------------------------------
        |
        | A calendar can display an event originating elsewhere.
        |
        | This is a reference to the original event, not a copy.
        | The destination calendar is derived from the calendar_uuid.
        |
        */

        Schema::create('calendar_event_references', function (Blueprint $table) {
            $table->uuid('uuid')->primary();

            $table->uuid('calendar_uuid');
            $table->uuid('event_uuid');

            $table->uuid('created_by');
            $table->timestamp('created_at');

            $table->foreign('calendar_uuid')
                ->references('uuid')
                ->on('calendars')
                ->cascadeOnDelete();

            $table->foreign('event_uuid')
                ->references('uuid')
                ->on('events')
                ->cascadeOnDelete();

            $table->unique([
                'calendar_uuid',
                'event_uuid',
            ], 'calendar_event_references_unique');

            $table->index('event_uuid');
        });


        /*
        |--------------------------------------------------------------------------
        | Event Person Participants
        |--------------------------------------------------------------------------
        |
        | Persons participating in an event.
        |
        */

        Schema::create('event_person_participants', function (Blueprint $table) {
            $table->uuid('uuid')->primary();

            $table->uuid('event_uuid');
            $table->uuid('person_uuid');

            $table->uuid('created_by');
            $table->timestamp('created_at');

            $table->foreign('event_uuid')
                ->references('uuid')
                ->on('events')
                ->cascadeOnDelete();

            $table->unique([
                'event_uuid',
                'person_uuid',
            ], 'event_person_participants_unique');

            $table->index('person_uuid');
        });


        /*
        |--------------------------------------------------------------------------
        | Event Horse Participants
        |--------------------------------------------------------------------------
        |
        | Horses participating in an event.
        |
        */

        Schema::create('event_horse_participants', function (Blueprint $table) {
            $table->uuid('uuid')->primary();

            $table->uuid('event_uuid');
            $table->uuid('horse_uuid');

            $table->uuid('created_by');
            $table->timestamp('created_at');

            $table->foreign('event_uuid')
                ->references('uuid')
                ->on('events')
                ->cascadeOnDelete();

            $table->unique([
                'event_uuid',
                'horse_uuid',
            ], 'event_horse_participants_unique');

            $table->index('horse_uuid');
        });


        /*
        |--------------------------------------------------------------------------
        | Event Comments
        |--------------------------------------------------------------------------
        |
        | Each comment belongs to exactly one event.
        | Comment visibility is inherited from its event.
        |
        */

        Schema::create('event_comments', function (Blueprint $table) {
            $table->uuid('uuid')->primary();

            $table->uuid('event_uuid');
            $table->uuid('author_person_uuid');

            $table->text('content');

            $table->uuid('created_by');
            $table->timestamp('created_at');

            $table->uuid('updated_by')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->uuid('deleted_by')->nullable();
            $table->timestamp('deleted_at')->nullable();

            $table->foreign('event_uuid')
                ->references('uuid')
                ->on('events')
                ->cascadeOnDelete();

            $table->index([
                'event_uuid',
                'created_at',
            ], 'event_comments_event_index');

            $table->index('author_person_uuid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_comments');
        Schema::dropIfExists('event_horse_participants');
        Schema::dropIfExists('event_person_participants');
        Schema::dropIfExists('calendar_event_references');
        Schema::dropIfExists('event_permissions');
        Schema::dropIfExists('events');
        Schema::dropIfExists('calendar_permissions');
        Schema::dropIfExists('calendars');
    }
};
