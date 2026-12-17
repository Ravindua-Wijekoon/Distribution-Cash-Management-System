<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dealerships = K.M.S.'s distribution arms. Each dealership *is* a brand/product
 * line (e.g. Manchee). The system owner (K.M.S. DISTRIBUTORS) is a fixed config
 * constant, never a row here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dealerships', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dealerships');
    }
};
