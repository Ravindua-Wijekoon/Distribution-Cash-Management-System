<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * cash_forms — one uploaded/issued daily form for one lorry, one route,
 * one dealership, one date. Header carries Dealership, Date, Route.
 * Form-level money totals are denormalised for fast reporting.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_forms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dealership_id')->constrained('dealerships')->restrictOnDelete();
            $table->foreignId('route_id')->constrained('routes')->restrictOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->date('form_date');
            $table->string('reference_no')->nullable();
            $table->string('source_filename')->nullable();
            $table->enum('status', ['issued', 'partially_reconciled', 'reconciled', 'closed'])->default('issued');

            $table->decimal('total_billed', 14, 2)->default(0);
            $table->decimal('total_cash', 14, 2)->default(0);
            $table->decimal('total_cheque', 14, 2)->default(0);
            $table->decimal('total_credit', 14, 2)->default(0);
            $table->decimal('total_cancelled', 14, 2)->default(0);

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['dealership_id', 'form_date']);
            $table->index(['route_id', 'form_date']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_forms');
    }
};
