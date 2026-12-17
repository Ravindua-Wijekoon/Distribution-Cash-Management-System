<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * shop_transactions — denormalised, append-only history ledger written per line
 * outcome. Powers fast shop history & analytics (income per dealership/method,
 * outstanding credit, cheque pipeline) and gives an immutable audit trail even
 * if a form is later edited.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained('shops')->restrictOnDelete();
            $table->foreignId('dealership_id')->constrained('dealerships')->restrictOnDelete();
            $table->foreignId('route_id')->nullable()->constrained('routes')->nullOnDelete();
            $table->foreignId('cash_form_id')->constrained('cash_forms')->cascadeOnDelete();
            $table->foreignId('cash_form_line_id')->constrained('cash_form_lines')->cascadeOnDelete();
            $table->date('transaction_date');

            $table->decimal('bill_amount', 14, 2)->default(0);
            $table->decimal('purchased_amount', 14, 2)->default(0);
            $table->decimal('cancelled_amount', 14, 2)->default(0);
            $table->decimal('cash_amount', 14, 2)->default(0);
            $table->decimal('cheque_amount', 14, 2)->default(0);
            $table->decimal('credit_amount', 14, 2)->default(0);

            $table->enum('outcome', ['completed', 'cancelled', 'partially_cancelled']);
            $table->boolean('is_adjustment')->default(false); // post-reconciliation edits append adjusting rows
            $table->timestamps();

            $table->index(['shop_id', 'dealership_id']);
            $table->index(['shop_id', 'transaction_date']);
            $table->index('cash_form_line_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_transactions');
    }
};
