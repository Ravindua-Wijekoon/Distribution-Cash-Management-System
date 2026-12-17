<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->date('revenue_licence_expiry_date')->nullable()->after('is_active');
            $table->date('insurance_expiry_date')->nullable()->after('revenue_licence_expiry_date');
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn(['revenue_licence_expiry_date', 'insurance_expiry_date']);
        });
    }
};
