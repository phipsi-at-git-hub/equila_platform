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
        Schema::create('calendars', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 150);
            $table->text('description')->nullable();

            $table->string('color_origin', 20)->default('theme'); 
            $table->string('color_value', 20)->default('slate'); 

            $table->string('owner_type', 20);
            $table->uuid('owner_id');

            $table->boolean('is_main')->default(false);
            $table->string('status', 20)->default('active');
            $table->uuid('merged_into_id')->nullable();

            $table->string('visibility', 20)->default('private');
            $table->boolean('comments_enabled')->default(true);

            $table->timestampTz('created_at')->useCurrent();
            $table->uuid('created_by')->nullable();
            $table->timestampTz('updated_at')->useCurrent();
            $table->uuid('updated_by')->nullable();

            $table->index(['owner_type', 'owner_id'], 'calendars_owner_index');
            $table->index(['status', 'is_main'], 'calendars_status_main_index');
        });

        DB::statement("
            ALTER TABLE calendars
            ADD CONSTRAINT calendars_merged_into_id_foreign
            FOREIGN KEY (merged_into_id)
            REFERENCES calendars (id)
            ON DELETE RESTRICT
        ");

        DB::statement("
            ALTER TABLE calendars
            ADD CONSTRAINT calendars_owner_type_check
            CHECK (owner_type IN ('user', 'community'))
        ");

        DB::statement("
            ALTER TABLE calendars
            ADD CONSTRAINT calendars_status_check
            CHECK (status IN ('active', 'merged', 'archived'))
        ");

        DB::statement("
            ALTER TABLE calendars
            ADD CONSTRAINT calendars_visibility_check
            CHECK (visibility IN ('private', 'protected', 'public'))
        ");

        DB::statement("
            ALTER TABLE calendars
            ADD CONSTRAINT calendars_merge_state_check
            CHECK (
                (status = 'merged' AND merged_into_id IS NOT NULL)
                OR
                (status <> 'merged' AND merged_into_id IS NULL)
            )
        ");

        DB::statement("
            ALTER TABLE calendars
            ADD CONSTRAINT calendars_merge_target_not_self_check
            CHECK (merged_into_id IS NULL OR merged_into_id <> id)
        ");

        DB::statement("
            CREATE UNIQUE INDEX calendars_one_active_main_per_owner
            ON calendars (owner_type, owner_id)
            WHERE is_main = TRUE AND status = 'active'
        ");

        DB::statement("
            ALTER TABLE calendars 
            ADD CONSTRAINT calendars_color_origin_check 
            CHECK (color_origin IN ('theme', 'individual'))
        ");

        Schema::create('calendar_permissions', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('calendar_id')
                ->constrained('calendars')
                ->cascadeOnDelete();

            $table->string('grantee_type', 20);
            $table->uuid('grantee_id');
            $table->string('permission', 20);
            $table->string('status', 20)->default('pending');

            $table->timestampTz('created_at')->useCurrent();
            $table->uuid('created_by')->nullable();
            $table->timestampTz('updated_at')->useCurrent();
            $table->uuid('updated_by')->nullable();

            $table->unique(
                ['calendar_id', 'grantee_type', 'grantee_id', 'permission'],
                'calendar_permissions_grantee_unique'
            );

            $table->index(
                ['grantee_type', 'grantee_id'],
                'calendar_permissions_grantee_index'
            );
        });

        DB::statement("
            ALTER TABLE calendar_permissions
            ADD CONSTRAINT calendar_permissions_grantee_type_check
            CHECK (grantee_type IN ('user', 'person', 'horse', 'community'))
        ");

        DB::statement("
            ALTER TABLE calendar_permissions
            ADD CONSTRAINT calendar_permissions_permission_check
            CHECK (permission IN ('owner', 'read', 'write', 'comment', 'manage', 'share'))
        ");

        DB::statement("
            ALTER TABLE calendar_permissions
            ADD CONSTRAINT calendar_permissions_status_check
            CHECK (status IN ('pending', 'approved', 'denied'))
        ");

        Schema::create('events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title', 200);
            $table->text('description')->nullable();

            $table->string('color_origin', 20)->default('theme'); 
            $table->string('color_value', 20)->default('slate'); 

            $table->timestampTz('start_at');
            $table->timestampTz('end_at')->nullable();

            $table->string('location', 255)->nullable();

            $table->foreignUuid('author_user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignUuid('calendar_id')
                ->constrained('calendars')
                ->restrictOnDelete();

            $table->string('visibility', 20)->default('private');
            $table->boolean('comments_enabled')->default(true);

            $table->timestampTz('created_at')->useCurrent();
            $table->uuid('created_by')->nullable();
            $table->timestampTz('updated_at')->useCurrent();
            $table->uuid('updated_by')->nullable();

            $table->index('start_at', 'events_start_at_index');
            $table->index('author_user_id', 'events_author_user_index');
            $table->index('calendar_id', 'events_calendar_index');
        });

        DB::statement("
            ALTER TABLE events
            ADD CONSTRAINT events_visibility_check
            CHECK (visibility IN ('private', 'protected', 'public'))
        ");

        DB::statement("
            ALTER TABLE events
            ADD CONSTRAINT events_end_after_start_check
            CHECK (end_at IS NULL OR end_at >= start_at)
        ");

        DB::statement("
            ALTER TABLE events 
            ADD CONSTRAINT events_color_origin_check 
            CHECK (color_origin IN ('theme', 'individual'))
        ");

        Schema::create('event_permissions', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('event_id')
                ->constrained('events')
                ->cascadeOnDelete();

            $table->string('grantee_type', 20);
            $table->uuid('grantee_id');
            $table->string('permission', 20);
            $table->string('status', 20)->default('pending');
            $table->string('source', 20)->default('explicit');

            $table->timestampTz('created_at')->useCurrent();
            $table->uuid('created_by')->nullable();
            $table->timestampTz('updated_at')->useCurrent();
            $table->uuid('updated_by')->nullable();

            $table->unique(
                ['event_id', 'grantee_type', 'grantee_id', 'permission'],
                'event_permissions_grantee_unique'
            );

            $table->index(
                ['grantee_type', 'grantee_id'],
                'event_permissions_grantee_index'
            );
        });

        DB::statement("
            ALTER TABLE event_permissions
            ADD CONSTRAINT event_permissions_grantee_type_check
            CHECK (grantee_type IN ('user', 'person', 'horse', 'community'))
        ");

        DB::statement("
            ALTER TABLE event_permissions
            ADD CONSTRAINT event_permissions_permission_check
            CHECK (permission IN ('read', 'write', 'comment', 'manage', 'share'))
        ");

        DB::statement("
            ALTER TABLE event_permissions
            ADD CONSTRAINT event_permissions_status_check
            CHECK (status IN ('pending', 'approved', 'denied'))
        ");

        DB::statement("
            ALTER TABLE event_permissions
            ADD CONSTRAINT event_permissions_source_check
            CHECK (source IN ('explicit', 'calendar_snapshot', 'participant'))
        ");

        Schema::create('event_publications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignUuid('community_id')->constrained('communities')->cascadeOnDelete();
            $table->uuid('group_id')->nullable();
            $table->timestampTz('published_at')->useCurrent();
            $table->foreignUuid('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('created_at')->useCurrent();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['community_id', 'published_at'], 'event_publications_community_published_index');
            $table->index(['group_id', 'published_at'], 'event_publications_group_published_index');
        });
        DB::statement("ALTER TABLE event_publications ADD CONSTRAINT event_publications_group_community_foreign FOREIGN KEY (group_id, community_id) REFERENCES community_groups(id, community_id) ON DELETE CASCADE");
        DB::statement("CREATE UNIQUE INDEX event_publications_community_unique ON event_publications(event_id, community_id) WHERE group_id IS NULL");
        DB::statement("CREATE UNIQUE INDEX event_publications_group_unique ON event_publications(event_id, group_id) WHERE group_id IS NOT NULL");

        Schema::create('event_person_participants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            
            $table->foreignUuid('event_id')
                ->constrained('events')
                ->cascadeOnDelete();

            $table->foreignUuid('person_id')
                ->constrained('persons')
                ->cascadeOnDelete();

            $table->timestampTz('created_at')->useCurrent();
            $table->uuid('created_by')->nullable();
            $table->timestampTz('updated_at')->useCurrent();
            $table->uuid('updated_by')->nullable();

            $table->unique(['event_id', 'person_id'], 'event_person_participants_event_person_unique');
            $table->index('person_id', 'event_person_participants_person_index');
        });

        Schema::create('event_horse_participants', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('event_id')
                ->constrained('events')
                ->cascadeOnDelete();

            $table->foreignUuid('horse_id')
                ->constrained('horses')
                ->cascadeOnDelete();

            $table->timestampTz('created_at')->useCurrent();
            $table->uuid('created_by')->nullable();
            $table->timestampTz('updated_at')->useCurrent();
            $table->uuid('updated_by')->nullable();

            $table->unique(['event_id', 'horse_id'], 'event_horse_participants_event_horse_unique');
            $table->index('horse_id', 'event_horse_participants_horse_index');
        });

        Schema::create('event_comments', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('event_id')
                ->constrained('events')
                ->cascadeOnDelete();

            $table->foreignUuid('author_user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('content');

            $table->timestampTz('created_at')->useCurrent();
            $table->uuid('created_by')->nullable();

            $table->timestampTz('deleted_at')->nullable();
            $table->uuid('deleted_by')->nullable();

            $table->index(
                ['event_id', 'created_at'],
                'event_comments_event_created_index'
            );

            $table->index(
                'author_user_id',
                'event_comments_author_user_index'
            );
        });

        /*
        |--------------------------------------------------------------------------
        | Audit Foreign Keys
        |--------------------------------------------------------------------------
        */

        $auditTables = [
            'calendars' => ['created_by', 'updated_by'],
            'calendar_permissions' => ['created_by', 'updated_by'],
            'events' => ['created_by', 'updated_by'],
            'event_permissions' => ['created_by', 'updated_by'],
            'event_person_participants' => ['created_by', 'updated_by'],
            'event_horse_participants' => ['created_by', 'updated_by'],
            'event_comments' => ['created_by', 'deleted_by'],
        ];

        foreach ($auditTables as $tableName => $columns) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName, $columns) {
                foreach ($columns as $column) {
                    $table->foreign($column, "{$tableName}_{$column}_foreign")
                        ->references('id')
                        ->on('users')
                        ->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        $this->dropCalendarAndEventTables();
    }

    private function dropCalendarAndEventTables(): void
    {
        Schema::dropIfExists('event_comments');
        Schema::dropIfExists('event_horse_participants');
        Schema::dropIfExists('event_person_participants');
        Schema::dropIfExists('event_publications');
        Schema::dropIfExists('event_permissions');
        Schema::dropIfExists('events');
        Schema::dropIfExists('calendar_permissions');
        Schema::dropIfExists('calendars');
    }
};
