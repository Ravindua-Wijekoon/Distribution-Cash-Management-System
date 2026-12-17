<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A bounced cheque (from either a bill payment or a credit repayment) can be
 * repaid over several separate collections before it's considered settled.
 * Exactly one of cheque_detail_id / credit_payment_cheque_detail_id is set,
 * pointing at whichever table the original bounced cheque lives in.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bounced_cheque_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cheque_detail_id')->nullable()->constrained('cheque_details')->cascadeOnDelete();
            $table->foreignId('credit_payment_cheque_detail_id')->nullable();
            $table->foreign('credit_payment_cheque_detail_id', 'bcs_credit_payment_cheque_detail_fk')
                ->references('id')->on('credit_payment_cheque_details')->cascadeOnDelete();
            $table->foreignId('shop_id')->constrained('shops')->cascadeOnDelete();
            $table->foreignId('dealership_id')->constrained('dealerships')->cascadeOnDelete();
            $table->enum('method', ['cash', 'cheque'])->default('cash');
            $table->decimal('amount', 12, 2);
            $table->date('paid_on');
            $table->string('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['shop_id', 'dealership_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bounced_cheque_settlements');
    }
};
