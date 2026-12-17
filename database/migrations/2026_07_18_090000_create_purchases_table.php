<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * purchases — one row per invoice for stock K.M.S. buys from a dealership's
 * company, paid cash or on credit. A cash purchase is recorded already paid;
 * a credit purchase starts unpaid until a purchase_payment settles it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dealership_id')->constrained('dealerships')->restrictOnDelete();
            $table->string('invoice_number')->nullable();
            $table->enum('method', ['cash', 'credit'])->default('cash');
            $table->decimal('amount', 14, 2);
            $table->date('purchased_on');
            $table->enum('payment_status', ['paid', 'unpaid'])->default('unpaid');
            $table->string('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['dealership_id', 'purchased_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchases');
    }
};
