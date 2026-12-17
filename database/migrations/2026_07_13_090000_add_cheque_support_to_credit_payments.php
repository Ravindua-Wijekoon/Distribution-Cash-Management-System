<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A credit repayment can be made by cheque, not just cash. credit_payments
 * gets a method flag; credit_payment_cheque_details mirrors cheque_details
 * (its own table, since a credit payment isn't tied to a cash_form_line the
 * way an ordinary Payment is) so cheques from credit repayments get the same
 * pending -> deposited -> cleared|bounced|returned lifecycle tracking.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('credit_payments', function (Blueprint $table) {
            $table->enum('method', ['cash', 'cheque'])->default('cash')->after('shop_id');
        });

        Schema::create('credit_payment_cheque_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('credit_payment_id')->constrained('credit_payments')->cascadeOnDelete();
            $table->string('cheque_number');
            $table->string('bank_name');
            $table->string('branch')->nullable();
            $table->date('deposit_date');
            $table->enum('status', ['pending', 'deposited', 'cleared', 'bounced', 'returned'])->default('pending');
            $table->date('cleared_date')->nullable();
            $table->timestamps();

            $table->index(['status', 'deposit_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_payment_cheque_details');

        Schema::table('credit_payments', function (Blueprint $table) {
            $table->dropColumn('method');
        });
    }
};
