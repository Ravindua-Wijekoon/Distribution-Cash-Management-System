<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * distribution_expenses — operating expenses incurred per dealership (e.g.
 * loading charges, delivery costs). A transactional log like tax_payments,
 * not master data, so no soft deletes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('distribution_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dealership_id')->constrained()->restrictOnDelete();
            $table->foreignId('distribution_expense_type_id')->constrained();
            $table->decimal('amount', 14, 2);
            $table->date('expense_date');
            $table->string('document_path')->nullable();
            $table->string('document_original_name')->nullable();
            $table->string('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['dealership_id', 'expense_date']);
            $table->index(['distribution_expense_type_id', 'expense_date'], 'distribution_expenses_type_expense_date_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('distribution_expenses');
    }
};
