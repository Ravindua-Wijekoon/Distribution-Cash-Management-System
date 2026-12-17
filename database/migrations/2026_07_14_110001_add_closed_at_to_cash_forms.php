<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * closed_at: exactly when the form was completed & locked. Needed as its own
 * column (not just updated_at) because other actions — like adjusting totals
 * after a held bill is transferred off an already-closed form — legitimately
 * touch a closed form afterward, which would otherwise corrupt "how long has
 * this been closed" for the grace-period check.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cash_forms', function (Blueprint $table) {
            $table->timestamp('closed_at')->nullable()->after('status');
        });

        // Best-effort backfill: for forms already closed, updated_at is the
        // closest available approximation of when that happened.
        DB::table('cash_forms')->where('status', 'closed')->update(['closed_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('cash_forms', function (Blueprint $table) {
            $table->dropColumn('closed_at');
        });
    }
};
