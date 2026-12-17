<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A shop can carry separate credit balances with different dealerships (a
 * shop_transaction is billed under one dealership at a time). A repayment
 * now targets one dealership's balance specifically, so it needs recording
 * — and the FIFO allocation needs to stay within that dealership's
 * transactions rather than draining across all of them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('credit_payments', function (Blueprint $table) {
            $table->foreignId('dealership_id')->nullable()->after('shop_id')->constrained('dealerships')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('credit_payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dealership_id');
        });
    }
};
