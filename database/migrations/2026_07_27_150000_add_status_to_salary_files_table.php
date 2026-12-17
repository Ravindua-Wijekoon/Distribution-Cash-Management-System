<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('salary_files', function (Blueprint $table) {
            $table->string('status')->default('open')->after('month');
            $table->timestamp('closed_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('salary_files', function (Blueprint $table) {
            $table->dropColumn(['status', 'closed_at']);
        });
    }
};
