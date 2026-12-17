<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cheque details for a settlement paid by cheque, with its own
 * pending -> deposited -> cleared|bounced|returned lifecycle. If this cheque
 * itself bounces, the settlement it belongs to stops counting toward its
 * parent bounced cheque's settled amount (see BouncedChequeSettlementService).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bounced_cheque_settlement_cheque_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bounced_cheque_settlement_id');
            $table->foreign('bounced_cheque_settlement_id', 'bcscd_settlement_fk')
                ->references('id')->on('bounced_cheque_settlements')->cascadeOnDelete();
            $table->string('cheque_number');
            $table->string('bank_name');
            $table->string('branch')->nullable();
            $table->date('deposit_date');
            $table->enum('status', ['pending', 'deposited', 'cleared', 'bounced', 'returned'])->default('pending');
            $table->date('cleared_date')->nullable();
            $table->timestamps();

            $table->index(['status', 'deposit_date'], 'bcscd_status_deposit_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bounced_cheque_settlement_cheque_details');
    }
};
