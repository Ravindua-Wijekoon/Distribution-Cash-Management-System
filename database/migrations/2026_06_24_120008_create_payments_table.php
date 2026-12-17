<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * payments — settlement records for a line. Supports split payments and
 * multiple cheques per line. dealership_id / shop_id are denormalised from
 * the parent form so the shop view can group without joins.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_form_line_id')->constrained('cash_form_lines')->cascadeOnDelete();
            $table->foreignId('shop_id')->constrained('shops')->restrictOnDelete();
            $table->foreignId('dealership_id')->constrained('dealerships')->restrictOnDelete();
            $table->enum('method', ['cash', 'cheque', 'credit']);
            $table->decimal('amount', 14, 2);
            $table->date('received_date')->nullable();
            $table->timestamps();

            $table->index(['shop_id', 'dealership_id', 'method']);
            $table->index('received_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
