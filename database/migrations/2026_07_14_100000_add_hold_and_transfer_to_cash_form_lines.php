<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A line can be put "on hold" when the shop was closed on the visit — the
 * bill still stands but nothing was collected this trip. A held line no
 * longer blocks completing the form. It can later be transferred to a
 * different (typically later-dated) cash form for the same dealership and
 * route; transferred_from_cash_form_id lets the destination form show where
 * the line came from.
 */
return new class extends Migration
{
    public function up(): void
    {
        // SQLite (used in tests) has no native ENUM type — Laravel's enum()
        // column there isn't a real constraint, so any string round-trips
        // fine without an ALTER. Only MySQL needs the column definition
        // itself widened to accept the new value.
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE cash_form_lines MODIFY status ENUM('pending', 'completed', 'cancelled', 'partially_cancelled', 'held') NOT NULL DEFAULT 'pending'");
        }

        Schema::table('cash_form_lines', function (Blueprint $table) {
            $table->foreignId('transferred_from_cash_form_id')->nullable()->after('cash_form_id')->constrained('cash_forms')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cash_form_lines', function (Blueprint $table) {
            $table->dropConstrainedForeignId('transferred_from_cash_form_id');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE cash_form_lines MODIFY status ENUM('pending', 'completed', 'cancelled', 'partially_cancelled') NOT NULL DEFAULT 'pending'");
        }
    }
};
