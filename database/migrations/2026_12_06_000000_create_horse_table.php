<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('horses', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('owner_id')
                ->nullable()
                ->constrained('persons')
                ->nullOnDelete();

            $table->foreignUuid('stable_id')
                ->nullable()
                ->constrained('stables')
                ->nullOnDelete();

            $table->string('name');

            $table->date('birthdate');

            $table->string('gender', 20);

            $table->string('breed');

            $table->string('mother_name')->nullable();

            $table->foreignUuid('mother_id')->nullable();

            $table->string('father_name')->nullable();

            $table->foreignUuid('father_id')->nullable();

            $table->timestamp('created_at')->nullable();
            $table->uuid('created_by')->nullable();

            $table->timestamp('updated_at')->nullable();
            $table->uuid('updated_by')->nullable();

            $table->index('name');
            $table->index('birthdate');
            $table->index('gender');
            $table->index('breed');
        });

        Schema::table('horses', function (Blueprint $table) {
            $table->foreign('mother_id')
                ->references('id')
                ->on('horses')
                ->nullOnDelete();

            $table->foreign('father_id')
                ->references('id')
                ->on('horses')
                ->nullOnDelete();
        }); 
    }

    public function down(): void
    {
        Schema::dropIfExists('horses');
    }
};
