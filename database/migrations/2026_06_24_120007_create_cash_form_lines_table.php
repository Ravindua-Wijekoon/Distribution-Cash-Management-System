<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * cash_form_lines — each outlet line on a form (a bill / invoice line).
 * The same shop may legitimately appear multiple times (multiple invoices);
 * each is its own line and is NOT merged.
 *
 * Line balance rule: cash + cheque + credit + cancelled = bill_amount.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_form_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_form_id')->constrained('cash_forms')->cascadeOnDelete();
            $table->foreignId('shop_id')->constrained('shops')->restrictOnDelete();
            $table->unsignedInteger('line_no');
            $table->string('section_label')->nullable(); // e.g. "T/C"
            $table->string('parsed_name')->nullable();    // raw outlet text from Excel

            $table->decimal('bill_amount', 14, 2);
            $table->decimal('purchased_amount', 14, 2)->default(0);
            $table->decimal('cancelled_amount', 14, 2)->default(0);
            $table->decimal('cash_amount', 14, 2)->default(0);
            $table->decimal('cheque_amount', 14, 2)->default(0);
            $table->decimal('credit_amount', 14, 2)->default(0);

            $table->enum('status', ['pending', 'completed', 'cancelled', 'partially_cancelled'])->default('pending');
            $table->string('note')->nullable();
            $table->timestamp('reconciled_at')->nullable();
            $table->timestamps();

            $table->index(['cash_form_id', 'line_no']);
            $table->index(['shop_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_form_lines');
    }
};
