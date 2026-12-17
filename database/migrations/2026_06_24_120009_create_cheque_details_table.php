<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * cheque_details — extends a cheque payment with number, bank, deposit date,
 * and the cheque status lifecycle (pending -> deposited -> cleared|bounced|returned).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cheque_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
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
        Schema::dropIfExists('cheque_details');
    }
};
