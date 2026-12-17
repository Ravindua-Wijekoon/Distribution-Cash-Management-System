<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * statutory_payments — EPF/ETF payments made by the company. A transactional
 * log like vehicle_expenses/credit_payments, not master data, so no soft
 * deletes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('statutory_payments', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // epf | etf
            $table->decimal('amount', 14, 2);
            $table->date('payment_date');
            $table->string('document_path')->nullable();
            $table->string('document_original_name')->nullable();
            $table->string('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['type', 'payment_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('statutory_payments');
    }
};
