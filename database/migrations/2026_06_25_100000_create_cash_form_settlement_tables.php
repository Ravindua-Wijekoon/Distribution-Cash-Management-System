<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cash settlement for when the lorry returns to the office:
 *  - deposits the rep made to the bank before returning
 *  - expenses the rep paid out of the collected cash
 * The cash to hand over = total cash collected − deposits − expenses.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_form_deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_form_id')->constrained('cash_forms')->cascadeOnDelete();
            $table->decimal('amount', 14, 2);
            $table->string('bank');
            $table->string('account_no')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('cash_form_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_form_id')->constrained('cash_forms')->cascadeOnDelete();
            $table->string('description');
            $table->decimal('amount', 14, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_form_expenses');
        Schema::dropIfExists('cash_form_deposits');
    }
};
