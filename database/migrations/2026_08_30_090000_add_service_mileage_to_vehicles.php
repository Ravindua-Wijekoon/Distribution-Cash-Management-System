<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->unsignedInteger('last_service_mileage_km')->nullable()->after('insurance_expiry_date');
            $table->unsignedInteger('next_service_due_mileage_km')->nullable()->after('last_service_mileage_km');
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn(['last_service_mileage_km', 'next_service_due_mileage_km']);
        });
    }
};
