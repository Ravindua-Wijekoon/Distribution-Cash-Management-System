<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A bounced cheque that's later fully repaid (via bounced-cheque settlements)
 * moves to 'settled' — a terminal status distinct from 'bounced' so it stops
 * blocking new billing for that shop/dealership but stays visibly different
 * from an ordinary cleared cheque in the pipeline. Uses Blueprint::change()
 * (not a raw MySQL-only ALTER) so the allowed-values list is also widened on
 * SQLite's emulated enum CHECK constraint, which the test suite runs against.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cheque_details', function (Blueprint $table) {
            $table->enum('status', ['pending', 'deposited', 'cleared', 'bounced', 'returned', 'settled'])->default('pending')->change();
        });
        Schema::table('credit_payment_cheque_details', function (Blueprint $table) {
            $table->enum('status', ['pending', 'deposited', 'cleared', 'bounced', 'returned', 'settled'])->default('pending')->change();
        });
    }

    public function down(): void
    {
        DB::table('cheque_details')->where('status', 'settled')->update(['status' => 'bounced']);
        DB::table('credit_payment_cheque_details')->where('status', 'settled')->update(['status' => 'bounced']);

        Schema::table('cheque_details', function (Blueprint $table) {
            $table->enum('status', ['pending', 'deposited', 'cleared', 'bounced', 'returned'])->default('pending')->change();
        });
        Schema::table('credit_payment_cheque_details', function (Blueprint $table) {
            $table->enum('status', ['pending', 'deposited', 'cleared', 'bounced', 'returned'])->default('pending')->change();
        });
    }
};
