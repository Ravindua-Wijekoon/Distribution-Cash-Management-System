<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A credit repayment can now be recorded from within a cash form's reconcile
 * screen (a shop settling an old balance while the rep is there). Tagging it
 * with the originating cash_form_id lets the reconcile page's "cash to hand
 * over" total include cash collected this way — it's real cash the rep is
 * holding that isn't reflected in any bill line. Standalone payments made
 * from the Credit Payments page keep this null.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('credit_payments', function (Blueprint $table) {
            $table->foreignId('cash_form_id')->nullable()->constrained('cash_forms')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('credit_payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cash_form_id');
        });
    }
};
