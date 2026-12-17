<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * purchase_payments — settles one credit purchase, paid cash or cheque.
 * purchase_id is indexed but not unique: if a payment's cheque bounces, the
 * purchase is reopened (unpaid) and a fresh payment is recorded, keeping the
 * bounced one for audit history rather than replacing it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained('purchases')->restrictOnDelete();
            $table->foreignId('dealership_id')->constrained('dealerships')->restrictOnDelete();
            $table->enum('method', ['cash', 'cheque'])->default('cash');
            $table->decimal('amount', 14, 2);
            $table->date('paid_on');
            $table->string('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('purchase_id');
            $table->index(['dealership_id', 'paid_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_payments');
    }
};
