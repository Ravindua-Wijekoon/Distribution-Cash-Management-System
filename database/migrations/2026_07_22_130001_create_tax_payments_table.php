<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * tax_payments — taxes the company has paid. A transactional log like
 * statutory_payments/vehicle_expenses, not master data, so no soft deletes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tax_type_id')->constrained();
            $table->decimal('amount', 14, 2);
            $table->date('payment_date');
            $table->string('document_path')->nullable();
            $table->string('document_original_name')->nullable();
            $table->string('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tax_type_id', 'payment_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_payments');
    }
};
