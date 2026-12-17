<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * route_shop pivot — which shops belong to a route (for easy filtering/planning).
 * Shops are shared, so this is many-to-many.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('route_shop', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_id')->constrained('routes')->cascadeOnDelete();
            $table->foreignId('shop_id')->constrained('shops')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['route_id', 'shop_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('route_shop');
    }
};
