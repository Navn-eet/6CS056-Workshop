<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Destructive and irreversible: this migration deletes every row in `courses`.
 *
 * The foreign key cannot be added while rows have no owner — MySQL raises 1452 — and the
 * brief's Overview instructs deleting the catalogue before this workshop, so the delete is
 * mandatory and must precede the ALTER.
 *
 * Re-running requires `migrate:rollback` first or `migrate:fresh`; `migrate` itself runs
 * pending migrations only, so it does not re-run this one.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // The brief's Overview instructs deleting the catalogue before this workshop. The
        // foreign key cannot be added while rows have no owner, so the delete is mandatory
        // and must precede the ALTER.
        DB::table('courses')->delete();

        Schema::table('courses', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->after('is_active')
                ->constrained()
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
