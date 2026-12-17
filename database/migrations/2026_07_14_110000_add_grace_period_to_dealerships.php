<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Grace period: how many days a dealership allows a shop's credit to stay
 * outstanding, counted from when the cash form it was billed on was
 * completed, before it's flagged as overdue on the dashboard.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dealerships', function (Blueprint $table) {
            $table->unsignedSmallInteger('grace_period_days')->default(0)->after('code');
        });
    }

    public function down(): void
    {
        Schema::table('dealerships', function (Blueprint $table) {
            $table->dropColumn('grace_period_days');
        });
    }
};
