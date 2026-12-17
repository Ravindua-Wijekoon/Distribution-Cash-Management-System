<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * purchase_payment_cheque_details — lifecycle of a cheque K.M.S. issues to a
 * dealership's company to settle a purchase. Mirrors credit_payment_cheque_details
 * but for an outgoing cheque: issue_date instead of deposit_date, and no
 * "returned"/"settled" states since a bounced one is simply reissued (see
 * purchase_payments migration) rather than tracked through a settlement chain.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_payment_cheque_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_payment_id')->constrained('purchase_payments')->cascadeOnDelete();
            $table->string('cheque_number');
            $table->string('bank_name');
            $table->string('branch')->nullable();
            $table->date('issue_date');
            $table->enum('status', ['pending', 'cleared', 'bounced'])->default('pending');
            $table->date('cleared_date')->nullable();
            $table->timestamps();

            $table->index(['status', 'issue_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_payment_cheque_details');
    }
};
