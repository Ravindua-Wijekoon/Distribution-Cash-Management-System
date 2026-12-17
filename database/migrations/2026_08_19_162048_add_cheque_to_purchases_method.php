<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A purchase can now be paid on the spot with a cheque handed to the
 * dealership's company (like a cash purchase, but the cheque can later
 * bounce and reopen the purchase as unpaid — same lifecycle a credit
 * purchase settled by cheque already has). Uses Blueprint::change() so
 * SQLite's emulated enum CHECK constraint is widened too, matching
 * 2026_07_14_063315_add_settled_status_to_cheque_statuses.php.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->enum('method', ['cash', 'credit', 'cheque'])->default('cash')->change();
        });
    }

    public function down(): void
    {
        DB::table('purchases')->where('method', 'cheque')->update(['method' => 'credit']);

        Schema::table('purchases', function (Blueprint $table) {
            $table->enum('method', ['cash', 'credit'])->default('cash')->change();
        });
    }
};
