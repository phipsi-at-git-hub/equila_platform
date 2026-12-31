<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Riding Account Credit Types
        |--------------------------------------------------------------------------
        */

        Schema::create('riding_account_credit_types', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->string('description')->nullable();
            $table->string('symbol', 20)->nullable();

            $table->unsignedSmallInteger('decimal_places')->default(2);

            $table->boolean('multiplier_allowed')->default(false);
            $table->boolean('is_active')->default(true);

            $table->foreignUuid('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignUuid('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestampsTz();
        });

        $now = now();

        DB::table('riding_account_credit_types')->insert([
            [
                'id' => (string) Str::uuid(),
                'code' => 'EUR',
                'name' => 'Euro',
                'description' => 'Cash balance in euros.',
                'symbol' => '€',
                'decimal_places' => 2,
                'multiplier_allowed' => true,
                'is_active' => true,
                'created_by' => null,
                'updated_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => (string) Str::uuid(),
                'code' => 'HOUR',
                'name' => 'Hours',
                'description' => 'Time credit in hours.',
                'symbol' => 'h',
                'decimal_places' => 2,
                'multiplier_allowed' => false,
                'is_active' => true,
                'created_by' => null,
                'updated_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => (string) Str::uuid(),
                'code' => 'UNIT',
                'name' => 'Units',
                'description' => 'Balance in freely usable units.',
                'symbol' => null,
                'decimal_places' => 2,
                'multiplier_allowed' => false,
                'is_active' => true,
                'created_by' => null,
                'updated_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Riding Accounts
        |--------------------------------------------------------------------------
        */

        Schema::create('riding_accounts', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->string('name', 150);
            $table->text('description')->nullable();

            $table->string('color_origin', 20)->default('theme'); 
            $table->string('color_value', 20)->default('slate'); 

            $table->string('owner_type', 30);
            $table->uuid('owner_id');

            $table->foreignUuid('beneficiary_person_id')
                ->constrained('persons')
                ->restrictOnDelete();

            $table->foreignUuid('credit_type_id')
                ->constrained('riding_account_credit_types')
                ->restrictOnDelete();

            $table->decimal('balance', 18, 4)->default(0);
            $table->boolean('allow_negative_balance')->default(false); 

            $table->date('expires_at')->nullable();

            $table->string('status', 20)->default('active');

            $table->timestampTz('archived_at')->nullable();

            $table->foreignUuid('archived_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('archive_reason')->nullable();

            $table->string('visibility', 20)->default('balance');

            $table->foreignUuid('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignUuid('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestampsTz();

            $table->index(['owner_type', 'owner_id']);
            $table->index('beneficiary_person_id');
            $table->index('credit_type_id');
            $table->index('status');
        });

        DB::statement("
            ALTER TABLE riding_accounts 
            ADD CONSTRAINT riding_accounts_color_origin_check 
            CHECK (color_origin IN ('theme', 'individual'))
        ");

        /*
        |--------------------------------------------------------------------------
        | Riding Account Organizers
        |--------------------------------------------------------------------------
        */

        Schema::create('riding_account_organizers', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignUuid('riding_account_id')
                ->constrained('riding_accounts')
                ->cascadeOnDelete();

            $table->string('organizer_type', 30);
            $table->uuid('organizer_id');

            $table->foreignUuid('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignUuid('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestampsTz();

            $table->unique(
                ['riding_account_id', 'organizer_type', 'organizer_id'],
                'riding_account_organizers_unique'
            );

            $table->index(['organizer_type', 'organizer_id']);
        });

        /*
        |--------------------------------------------------------------------------
        | Riding Account Participants
        |--------------------------------------------------------------------------
        */

        Schema::create('riding_account_participants', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignUuid('riding_account_id')
                ->constrained('riding_accounts')
                ->cascadeOnDelete();

            $table->string('participant_type', 30);
            $table->uuid('participant_id');

            $table->string('visibility', 20)->default('balance');

            $table->boolean('can_manage')->default(false);
            $table->boolean('can_credit')->default(false);
            $table->boolean('can_debit')->default(false);
            $table->boolean('can_manage_entries')->default(false);
            $table->boolean('can_manage_participants')->default(false);

            $table->foreignUuid('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignUuid('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestampsTz();

            $table->unique(
                ['riding_account_id', 'participant_type', 'participant_id'],
                'riding_account_participants_unique'
            );

            $table->index(['participant_type', 'participant_id']);
        });

        /*
        |--------------------------------------------------------------------------
        | Riding Account Entries
        |--------------------------------------------------------------------------
        |
        | Immutable transaction log.
        | Corrections are made exclusively through offsetting entries.
        |
        | created_at represents the booking timestamp.
        | No updated_at or updated_by because entries are immutable.
        |
        */

        Schema::create('riding_account_entries', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignUuid('riding_account_id')
                ->constrained('riding_accounts')
                ->restrictOnDelete();

            $table->unsignedBigInteger('sequence_number');

            $table->string('direction', 20);

            $table->decimal('amount', 18, 4);
            $table->decimal('balance_after', 18, 4);

            $table->decimal('multiplier', 12, 6)->nullable();

            $table->string('type', 50)->nullable();
            $table->text('comment')->nullable();

            $table->foreignUuid('event_id')
                ->nullable()
                ->constrained('events')
                ->nullOnDelete();

            $table->uuid('reversal_of_entry_id')->nullable();

            $table->foreignUuid('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestampTz('created_at')->useCurrent();

            $table->unique(
                ['riding_account_id', 'sequence_number'],
                'riding_account_entries_sequence_unique'
            );

            $table->index(['riding_account_id', 'created_at']);
            $table->index('event_id');
            $table->index('created_by');
            $table->index('reversal_of_entry_id');
        });

        DB::statement("
            ALTER TABLE riding_account_entries
            ADD CONSTRAINT riding_account_entries_reversal_of_entry_id_foreign
            FOREIGN KEY (reversal_of_entry_id)
            REFERENCES riding_account_entries (id)
            ON DELETE RESTRICT
        ");

        /*
        |--------------------------------------------------------------------------
        | Riding Account Credit Lots
        |--------------------------------------------------------------------------
        |
        | Each top-up creates a separate credit package.
        | Remaining amounts are updated as credit is consumed or expires.
        |
        */

        Schema::create('riding_account_credit_lots', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignUuid('riding_account_id')
                ->constrained('riding_accounts')
                ->restrictOnDelete();

            $table->foreignUuid('entry_id')
                ->unique()
                ->constrained('riding_account_entries')
                ->restrictOnDelete();

            $table->decimal('original_amount', 18, 4);
            $table->decimal('remaining_amount', 18, 4);

            $table->date('expires_at')->nullable();

            $table->timestampTz('expired_at')->nullable();

            $table->foreignUuid('expiration_entry_id')
                ->nullable()
                ->unique()
                ->constrained('riding_account_entries')
                ->restrictOnDelete();

            $table->foreignUuid('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignUuid('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestampsTz();

            $table->index(['riding_account_id', 'expires_at']);
        });

        /*
        |--------------------------------------------------------------------------
        | Riding Account Lot Consumptions
        |--------------------------------------------------------------------------
        |
        | Immutable mapping between debit entries and consumed credit lots.
        |
        | No updated_at or updated_by because consumption records
        | are append-only and must never be modified.
        |
        */

        Schema::create('riding_account_lot_consumptions', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignUuid('entry_id')
                ->constrained('riding_account_entries')
                ->restrictOnDelete();

            $table->foreignUuid('credit_lot_id')
                ->constrained('riding_account_credit_lots')
                ->restrictOnDelete();

            $table->decimal('amount', 18, 4);

            $table->foreignUuid('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestampTz('created_at')->useCurrent();

            $table->unique(
                ['entry_id', 'credit_lot_id'],
                'riding_account_lot_consumptions_unique'
            );

            $table->index('credit_lot_id');
        });

        /*
        |--------------------------------------------------------------------------
        | Riding Account Lifecycle Events
        |--------------------------------------------------------------------------
        |
        | Immutable history of account archival and restoration.
        |
        */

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

        /*
        |--------------------------------------------------------------------------
        | Database Constraints
        |--------------------------------------------------------------------------
        */

        DB::statement("
            ALTER TABLE riding_accounts
            ADD CONSTRAINT riding_accounts_owner_type_check
            CHECK (owner_type IN ('user', 'community'))
        ");

        DB::statement("
            ALTER TABLE riding_accounts
            ADD CONSTRAINT riding_accounts_status_check
            CHECK (status IN ('active', 'paused', 'completed'))
        ");

        DB::statement("
            ALTER TABLE riding_accounts
            ADD CONSTRAINT riding_accounts_visibility_check
            CHECK (visibility IN ('balance', 'entries', 'full'))
        ");

        DB::statement("
            ALTER TABLE riding_accounts
            ADD CONSTRAINT riding_accounts_balance_precision_check
            CHECK (balance = round(balance, 4))
        ");

        DB::statement("
            ALTER TABLE riding_account_organizers
            ADD CONSTRAINT riding_account_organizers_type_check
            CHECK (organizer_type IN ('user', 'community'))
        ");

        DB::statement("
            ALTER TABLE riding_account_participants
            ADD CONSTRAINT riding_account_participants_type_check
            CHECK (participant_type IN ('user', 'community'))
        ");

        DB::statement("
            ALTER TABLE riding_account_participants
            ADD CONSTRAINT riding_account_participants_visibility_check
            CHECK (visibility IN ('balance', 'entries', 'full'))
        ");

        DB::statement("
            ALTER TABLE riding_account_entries
            ADD CONSTRAINT riding_account_entries_direction_check
            CHECK (direction IN ('credit', 'debit'))
        ");

        DB::statement("
            ALTER TABLE riding_account_entries
            ADD CONSTRAINT riding_account_entries_amount_check
            CHECK (amount > 0)
        ");

        DB::statement("
            ALTER TABLE riding_account_entries
            ADD CONSTRAINT riding_account_entries_balance_precision_check
            CHECK (
                amount = round(amount, 4)
                AND balance_after = round(balance_after, 4)
                AND (multiplier IS NULL OR multiplier > 0)
            )
        ");

        DB::statement("
            ALTER TABLE riding_account_credit_lots
            ADD CONSTRAINT riding_account_credit_lots_amount_check
            CHECK (
                original_amount > 0
                AND remaining_amount >= 0
                AND remaining_amount <= original_amount
            )
        ");

        DB::statement("
            ALTER TABLE riding_account_credit_lots
            ADD CONSTRAINT riding_account_credit_lots_expiration_check
            CHECK (
                expired_at IS NULL
                OR expires_at IS NOT NULL
            )
        ");

        DB::statement("
            ALTER TABLE riding_account_lot_consumptions
            ADD CONSTRAINT riding_account_lot_consumptions_amount_check
            CHECK (amount > 0)
        ");

        DB::statement("
            ALTER TABLE riding_account_credit_types
            ADD CONSTRAINT riding_account_credit_types_decimal_places_check
            CHECK (decimal_places <= 4)
        ");

        DB::statement(<<<'SQL'
            ALTER TABLE riding_account_lifecycle_events
            ADD CONSTRAINT riding_account_lifecycle_action_check
            CHECK (action IN ('archived', 'restored'))
        SQL);

        /*
        |--------------------------------------------------------------------------
        | Immutable Credit Type
        |--------------------------------------------------------------------------
        */

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION prevent_riding_account_credit_type_change()
            RETURNS trigger AS $$
            BEGIN
                IF NEW.credit_type_id IS DISTINCT FROM OLD.credit_type_id THEN
                    RAISE EXCEPTION 'The credit type of a riding account is immutable.';
                END IF;

                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER riding_accounts_credit_type_immutable
            BEFORE UPDATE OF credit_type_id ON riding_accounts
            FOR EACH ROW
            EXECUTE FUNCTION prevent_riding_account_credit_type_change();
        SQL);

        /*
        |--------------------------------------------------------------------------
        | Immutable Ledger Entries and Consumptions
        |--------------------------------------------------------------------------
        */

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION prevent_riding_account_ledger_mutation()
            RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'Riding account ledger records are immutable.';
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER riding_account_entries_immutable
            BEFORE UPDATE OR DELETE ON riding_account_entries
            FOR EACH ROW
            EXECUTE FUNCTION prevent_riding_account_ledger_mutation();

            CREATE TRIGGER riding_account_lot_consumptions_immutable
            BEFORE UPDATE OR DELETE ON riding_account_lot_consumptions
            FOR EACH ROW
            EXECUTE FUNCTION prevent_riding_account_ledger_mutation();
        SQL);

        /*
        |--------------------------------------------------------------------------
        | Prevent Physical Deletion of Riding Accounts
        |--------------------------------------------------------------------------
        |
        | The history and ledger must remain permanently available.
        | Accounts can only be archived or restored.
        |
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
        /*
        |--------------------------------------------------------------------------
        | Remove Triggers and Functions
        |--------------------------------------------------------------------------
        */

        DB::unprepared(<<<'SQL'
            DROP TRIGGER IF EXISTS riding_accounts_prevent_delete
                ON riding_accounts;

            DROP FUNCTION IF EXISTS prevent_riding_account_delete();

            DROP TRIGGER IF EXISTS riding_account_lot_consumptions_immutable
                ON riding_account_lot_consumptions;

            DROP TRIGGER IF EXISTS riding_account_entries_immutable
                ON riding_account_entries;

            DROP FUNCTION IF EXISTS prevent_riding_account_ledger_mutation();

            DROP TRIGGER IF EXISTS riding_accounts_credit_type_immutable
                ON riding_accounts;

            DROP FUNCTION IF EXISTS prevent_riding_account_credit_type_change();
        SQL);

        /*
        |--------------------------------------------------------------------------
        | Drop Tables
        |--------------------------------------------------------------------------
        */

        Schema::dropIfExists('riding_account_lifecycle_events');
        Schema::dropIfExists('riding_account_lot_consumptions');
        Schema::dropIfExists('riding_account_credit_lots');
        Schema::dropIfExists('riding_account_entries');
        Schema::dropIfExists('riding_account_participants');
        Schema::dropIfExists('riding_account_organizers');
        Schema::dropIfExists('riding_accounts');
        Schema::dropIfExists('riding_account_credit_types');
    }
};
