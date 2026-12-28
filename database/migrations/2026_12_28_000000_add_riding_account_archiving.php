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
        Schema::table('riding_accounts', function (Blueprint $table): void {
            $table->timestampTz('archived_at')->nullable()->after('status');

            $table->foreignUuid('archived_by')
                ->nullable()
                ->after('archived_at')
                ->constrained('users')
                ->nullOnDelete();

            $table->text('archive_reason')->nullable()->after('archived_by');
        });

        Schema::create('riding_account_lifecycle_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignUuid('riding_account_id')
                ->constrained('riding_accounts')
                ->restrictOnDelete();

            $table->string('action', 20);
            $table->text('reason')->nullable();

            $table->foreignUuid('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestampTz('created_at')->useCurrent();

            $table->index(
                ['riding_account_id', 'created_at'],
                'riding_account_lifecycle_account_created_idx'
            );

            $table->index('action');
        });

        DB::statement(<<<'SQL'
            ALTER TABLE riding_account_lifecycle_events
            ADD CONSTRAINT riding_account_lifecycle_action_check
            CHECK (action IN ('archived', 'restored'))
        SQL);

        /*
         * Riding Accounts dürfen nicht physisch gelöscht werden.
         * Die Historie und das Ledger bleiben damit dauerhaft erhalten.
         */
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION prevent_riding_account_delete()
            RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'Riding Accounts cannot be deleted.';
            END;
            $$ LANGUAGE plpgsql;
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER riding_accounts_prevent_delete
            BEFORE DELETE ON riding_accounts
            FOR EACH ROW
            EXECUTE FUNCTION prevent_riding_account_delete();
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(
            'DROP TRIGGER IF EXISTS riding_accounts_prevent_delete ON riding_accounts'
        );

        DB::unprepared(
            'DROP FUNCTION IF EXISTS prevent_riding_account_delete()'
        );

        Schema::dropIfExists('riding_account_lifecycle_events');

        Schema::table('riding_accounts', function (Blueprint $table): void {
            $table->dropForeign(['archived_by']);
            $table->dropColumn([
                'archived_at',
                'archived_by',
                'archive_reason',
            ]);
        });
    }
};
