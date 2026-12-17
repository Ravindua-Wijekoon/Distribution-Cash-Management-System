<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A cheque K.M.S. writes to a dealership is post-dated — handed over now but
 * only claimable on the date written on it. "issue_date" read as though it
 * was handed over that day, which isn't the invariant that matters; rename
 * to claim_date, the date the dealership can present it at the bank.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_payment_cheque_details', function (Blueprint $table) {
            $table->renameColumn('issue_date', 'claim_date');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_payment_cheque_details', function (Blueprint $table) {
            $table->renameColumn('claim_date', 'issue_date');
        });
    }
};
