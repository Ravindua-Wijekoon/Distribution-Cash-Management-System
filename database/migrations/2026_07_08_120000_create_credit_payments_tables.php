<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * credit_payments / credit_payment_allocations — records a shop's later
 * repayment of previously extended credit. Each payment is split across one
 * or more shop_transactions via allocations, oldest outstanding balance
 * first, so the transaction ledger stays the single source of truth for how
 * much credit remains outstanding.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credit_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained('shops')->restrictOnDelete();
            $table->decimal('amount', 14, 2);
            $table->date('paid_on');
            $table->string('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['shop_id', 'paid_on']);
        });

        Schema::create('credit_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('credit_payment_id')->constrained('credit_payments')->cascadeOnDelete();
            $table->foreignId('shop_transaction_id')->constrained('shop_transactions')->restrictOnDelete();
            $table->decimal('amount', 14, 2);
            $table->timestamps();

            $table->index('shop_transaction_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_payment_allocations');
        Schema::dropIfExists('credit_payments');
    }
};
