<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * import_batches — audit of each cash-form upload (Parse -> Match -> Confirm).
 * cash_form_id is nullable: it is set only once the user confirms the import.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_form_id')->nullable()->constrained('cash_forms')->nullOnDelete();
            $table->foreignId('dealership_id')->nullable()->constrained('dealerships')->nullOnDelete();
            $table->foreignId('route_id')->nullable()->constrained('routes')->nullOnDelete();
            $table->date('form_date')->nullable();
            $table->string('original_filename');
            $table->string('stored_path')->nullable();
            $table->unsignedInteger('row_count')->default(0);
            $table->unsignedInteger('matched_count')->default(0);
            $table->unsignedInteger('needs_review_count')->default(0);
            $table->unsignedInteger('new_shop_count')->default(0);
            $table->enum('status', ['parsing', 'parsed', 'confirmed', 'failed'])->default('parsing');
            $table->json('parsed_payload')->nullable(); // staged parsed/matched rows before confirm
            $table->text('error_log')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_batches');
    }
};
