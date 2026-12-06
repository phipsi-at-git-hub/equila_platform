<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |---------------------------------------------------------------------------------------------
        | Calendars
        |---------------------------------------------------------------------------------------------
        | 
        | A calendar belongs to exactly one entity.
        | Ownership and permission are stored in calendar_permissons.
        | 
        */

        Schema::create('calendars', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->string('name');
            $table->text('description')->nullable();

            $table->string('visibility', 20)->default('private');

            $table->boolean('comments_enabled')->default(true);

            $table->uuid('created_by')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->uuid('updated_by')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->index('visibility');
            $table->index('created_by');
        });


        /*
        |---------------------------------------------------------------------------------------------
        | Calendar Permissions
        |---------------------------------------------------------------------------------------------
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
        | Public calendar subscription is represented by an
        | approved read permission.
        | 
        */

        Schema::create('calendar_permissions', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('calendar_id')
                ->constrained('calendars')
                ->cascadeOnDelete();

            $table->string('grantee_type', 20);
            $table->uuid('grantee_id');

            $table->string('permission', 30);
            $table->string('status', 20)->default('approved');

            $table->uuid('created_by')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->uuid('updated_by')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique([
                'calendar_id',
                'grantee_type',
                'grantee_id',
                'permission',
            ], 'calendar_permissions_unique_grantee');

            $table->index([
                'grantee_type',
                'grantee_id',
                'status',
            ], 'calendar_permissions_grantee_index');

            $table->index([
                'calendar_id',
                'status',
            ], 'calendar_permissions_status_index');
        });


        /*
        |---------------------------------------------------------------------------------------------
        | Events
        |---------------------------------------------------------------------------------------------
        | 
        | Events are independent objects.
        | source_calendar_id identifies their original calendar.
        | Events can exists without a source calendar. 
        | 
        | Deleting a source calendar delete its original events
        | Foreign calendar references are consequently removed as well.
        | 
        */

        Schema::create('events', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->string('title');
            $table->text('description')->nullable();

            $table->timestampTz('start_at');
            $table->timestampTz('end_at');

            $table->text('location')->nullable();

            $table->foreignUuid('author_person_id')
                ->constrained('persons');

            $table->foreignUuid('source_calendar_id')
                ->nullable()
                ->constrained('calendars')
                ->cascadeOnDelete();

            $table->string('visibility', 20)->default('private');

            $table->boolean('comments_enabled')->default(true);

            $table->uuid('created_by')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->uuid('updated_by')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->index('author_person_id');
            $table->index('source_calendar_id');
            $table->index('visibility');

            $table->index([
                'start_at',
                'end_at',
            ], 'events_period_index');
        });


        /*
        |---------------------------------------------------------------------------------------------
        | Event Permissions
        |---------------------------------------------------------------------------------------------
        | 
        | Individual permissions for events.
        | Permissions are independent of calendar permissions.
        | 
        | When an event is created inside a calendar, the current
        | calendar permissions are copied into this table.
        | 
        */

        Schema::create('event_permissions', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('event_id')
                ->constrained('events')
                ->cascadeOnDelete();

            $table->string('grantee_type', 20);
            $table->uuid('grantee_id');

            $table->string('permission', 30);
            $table->string('status', 20)->default('approved');

            $table->string('source', 20)->default('explicit');

            $table->uuid('created_by')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->uuid('updated_by')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique([
                'event_id',
                'grantee_type',
                'grantee_id',
                'permission',
            ], 'event_permissions_unique_grantee');

            $table->index([
                'grantee_type',
                'grantee_id',
                'status',
            ], 'event_permissions_grantee_index');

            $table->index([
                'event_id',
                'status',
            ], 'event_permissions_status_index');

            $table->index('source');
        });


        /*
        |---------------------------------------------------------------------------------------------
        | Calendar Event References
        |---------------------------------------------------------------------------------------------
        | 
        | A calendar can display an event originating elsewhere. 
        | 
        | This is a reference to the original event, not a copy.
        | The destination calendar is derived from the calendar_id.
        | 
        */

        Schema::create('calendar_event_references', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('calendar_id')
                ->constrained('calendars')
                ->cascadeOnDelete();

            $table->foreignUuid('event_id')
                ->constrained('events')
                ->cascadeOnDelete();

            $table->uuid('created_by')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->uuid('updated_by')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique([
                'calendar_id',
                'event_id',
            ], 'calendar_event_references_unique');

            $table->index('event_id');
        });


        /*
        |---------------------------------------------------------------------------------------------
        | Event Person Participants
        |---------------------------------------------------------------------------------------------
        | 
        | Persons participating in an event. 
        | 
        */

        Schema::create('event_person_participants', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('event_id')
                ->constrained('events')
                ->cascadeOnDelete();

            $table->foreignUuid('person_id')
                ->constrained('persons')
                ->cascadeOnDelete();

            $table->uuid('created_by')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->uuid('updated_by')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique([
                'event_id',
                'person_id',
            ], 'event_person_participants_unique');

            $table->index('person_id');
        });


        /*
        |---------------------------------------------------------------------------------------------
        | Event Horse Participants
        |---------------------------------------------------------------------------------------------
        | 
        | Horses participating in an event. 
        */

        Schema::create('event_horse_participants', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('event_id')
                ->constrained('events')
                ->cascadeOnDelete();

            $table->foreignUuid('horse_id')
                ->constrained('horses')
                ->cascadeOnDelete();

            $table->uuid('created_by')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->uuid('updated_by')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique([
                'event_id',
                'horse_id',
            ], 'event_horse_participants_unique');

            $table->index('horse_id');
        });


        /*
        |---------------------------------------------------------------------------------------------
        | Event Comments
        |---------------------------------------------------------------------------------------------
        | 
        | Each comment belongs to exactly one event. 
        | Comment visibility is inherited from its event.
        | 
        */

        Schema::create('event_comments', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('event_id')
                ->constrained('events')
                ->cascadeOnDelete();

            $table->foreignUuid('author_person_id')
                ->constrained('persons');

            $table->text('content');

            $table->uuid('created_by')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->uuid('updated_by')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->uuid('deleted_by')->nullable();
            $table->timestamp('deleted_at')->nullable();

            $table->index([
                'event_id',
                'created_at',
            ], 'event_comments_event_created_index');

            $table->index('author_person_id');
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
