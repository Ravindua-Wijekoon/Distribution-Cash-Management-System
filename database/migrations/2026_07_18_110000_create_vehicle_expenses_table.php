<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * vehicle_expenses — running log of what's spent on each lorry (fuel,
 * repairs, servicing, insurance), independent of any cash form. A
 * transactional log like credit_payments/purchases, not master data, so no
 * soft deletes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->enum('category', ['fuel', 'repair', 'maintenance', 'insurance', 'other'])->default('other');
            $table->decimal('amount', 14, 2);
            $table->date('expense_date');
            $table->string('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['vehicle_id', 'expense_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_expenses');
    }
};
