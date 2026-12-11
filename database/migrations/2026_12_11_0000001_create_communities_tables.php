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
        Schema::create('communities', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 150);
            $table->string('slug', 180)->unique();
            $table->text('description')->nullable();
            $table->string('visibility', 20)->default('protected');
            $table->string('status', 20)->default('active');
            $table->uuid('merged_into_id')->nullable();

            $table->timestampTz('created_at')->useCurrent();
            $table->uuid('created_by')->nullable();
            $table->timestampTz('updated_at')->useCurrent();
            $table->uuid('updated_by')->nullable();

            $table->index(['status', 'visibility'], 'communities_status_visibility_index');
        });

        DB::statement("
            ALTER TABLE communities
            ADD CONSTRAINT communities_merged_into_id_foreign
            FOREIGN KEY (merged_into_id)
            REFERENCES communities (id)
            ON DELETE SET NULL
        ");

        DB::statement("
            ALTER TABLE communities
            ADD CONSTRAINT communities_visibility_check
            CHECK (visibility IN ('private', 'protected', 'public'))
        ");

        DB::statement("
            ALTER TABLE communities
            ADD CONSTRAINT communities_status_check
            CHECK (status IN ('active', 'merged', 'archived'))
        ");

        DB::statement("
            ALTER TABLE communities
            ADD CONSTRAINT communities_merge_state_check
            CHECK (
                (status = 'merged' AND merged_into_id IS NOT NULL)
                OR
                (status <> 'merged' AND merged_into_id IS NULL)
            )
        ");

        Schema::create('community_entities', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('community_id')->constrained('communities')->cascadeOnDelete();
            $table->string('entity_type', 20);
            $table->uuid('entity_id');
            $table->string('relationship', 20)->default('primary');
            $table->timestampTz('created_at')->useCurrent();
            $table->uuid('created_by')->nullable();

            $table->unique(['entity_type', 'entity_id'], 'community_entities_entity_unique');
            $table->unique(['community_id', 'entity_type', 'entity_id'], 'community_entities_link_unique');
            $table->index('community_id', 'community_entities_community_index');
        });

        DB::statement("
            ALTER TABLE community_entities
            ADD CONSTRAINT community_entities_type_check
            CHECK (entity_type IN ('club', 'stable'))
        ");

        DB::statement("
            ALTER TABLE community_entities
            ADD CONSTRAINT community_entities_relationship_check
            CHECK (relationship IN ('primary', 'associated'))
        ");

        Schema::create('community_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('community_id')->constrained('communities')->cascadeOnDelete();
            $table->foreignUuid('person_id')->constrained('persons')->cascadeOnDelete();
            $table->string('status', 20)->default('active');
            $table->timestampTz('joined_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->uuid('created_by')->nullable();
            $table->timestampTz('updated_at')->useCurrent();
            $table->uuid('updated_by')->nullable();

            $table->unique(['community_id', 'person_id'], 'community_members_person_unique');
            $table->index(['person_id', 'status'], 'community_members_person_status_index');
        });

        DB::statement("
            ALTER TABLE community_members
            ADD CONSTRAINT community_members_status_check
            CHECK (status IN ('pending', 'active', 'suspended', 'left'))
        ");

        Schema::create('community_groups', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('community_id')->constrained('communities')->cascadeOnDelete();
            $table->foreignUuid('scope_stable_id')->nullable()->constrained('stables')->nullOnDelete();
            $table->string('name', 150);
            $table->string('slug', 180);
            $table->text('description')->nullable();
            $table->string('visibility', 20)->default('protected');
            $table->string('status', 20)->default('active');
            $table->timestampTz('created_at')->useCurrent();
            $table->uuid('created_by')->nullable();
            $table->timestampTz('updated_at')->useCurrent();
            $table->uuid('updated_by')->nullable();

            $table->unique(['community_id', 'slug'], 'community_groups_slug_unique');
            $table->index(['community_id', 'status'], 'community_groups_community_status_index');
        });

        DB::statement("
            ALTER TABLE community_groups
            ADD CONSTRAINT community_groups_visibility_check
            CHECK (visibility IN ('private', 'protected', 'public'))
        ");

        DB::statement("
            ALTER TABLE community_groups
            ADD CONSTRAINT community_groups_status_check
            CHECK (status IN ('active', 'archived'))
        ");

        Schema::create('community_group_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('group_id')->constrained('community_groups')->cascadeOnDelete();
            $table->foreignUuid('person_id')->constrained('persons')->cascadeOnDelete();
            $table->string('status', 20)->default('active');
            $table->timestampTz('joined_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->uuid('created_by')->nullable();

            $table->unique(['group_id', 'person_id'], 'community_group_members_person_unique');
            $table->index(['person_id', 'status'], 'community_group_members_person_status_index');
        });

        DB::statement("
            ALTER TABLE community_group_members
            ADD CONSTRAINT community_group_members_status_check
            CHECK (status IN ('pending', 'active', 'suspended', 'left'))
        ");

        Schema::create('community_posts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('community_id')->constrained('communities')->cascadeOnDelete();
            $table->foreignUuid('group_id')->nullable()->constrained('community_groups')->nullOnDelete();
            $table->foreignUuid('author_user_id')->constrained('users')->restrictOnDelete();
            $table->string('title', 200)->nullable();
            $table->text('content');
            $table->string('status', 20)->default('published');
            $table->timestampTz('created_at')->useCurrent();
            $table->uuid('created_by')->nullable();
            $table->timestampTz('updated_at')->useCurrent();
            $table->uuid('updated_by')->nullable();

            $table->index(['community_id', 'created_at'], 'community_posts_community_created_index');
            $table->index(['group_id', 'created_at'], 'community_posts_group_created_index');
            $table->index('author_user_id', 'community_posts_author_user_index');
        });

        DB::statement("
            ALTER TABLE community_posts
            ADD CONSTRAINT community_posts_status_check
            CHECK (status IN ('draft', 'published', 'hidden', 'deleted'))
        ");

        Schema::create('community_post_comments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('post_id')->constrained('community_posts')->cascadeOnDelete();
            $table->foreignUuid('author_user_id')->constrained('users')->restrictOnDelete();
            $table->text('content');
            $table->timestampTz('created_at')->useCurrent();
            $table->uuid('created_by')->nullable();
            $table->timestampTz('deleted_at')->nullable();
            $table->uuid('deleted_by')->nullable();

            $table->index(['post_id', 'created_at'], 'community_post_comments_post_created_index');
            $table->index('author_user_id', 'community_post_comments_author_user_index');
        });

        Schema::create('community_post_reactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('post_id')->constrained('community_posts')->cascadeOnDelete();
            $table->foreignUuid('person_id')->constrained('persons')->cascadeOnDelete();
            $table->string('reaction', 30);
            $table->timestampTz('created_at')->useCurrent();

            $table->unique(['post_id', 'person_id'], 'community_post_reactions_person_unique');
            $table->index('person_id', 'community_post_reactions_person_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_post_reactions');
        Schema::dropIfExists('community_post_comments');
        Schema::dropIfExists('community_posts');
        Schema::dropIfExists('community_group_members');
        Schema::dropIfExists('community_groups');
        Schema::dropIfExists('community_members');
        Schema::dropIfExists('community_entities');
        Schema::dropIfExists('communities');
    }
};
