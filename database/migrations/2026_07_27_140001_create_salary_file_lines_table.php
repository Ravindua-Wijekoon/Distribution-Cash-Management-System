<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salary_file_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salary_file_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained();
            $table->decimal('wage', 12, 2)->default(0);
            $table->decimal('bonus', 12, 2)->default(0);
            $table->decimal('loan_amount', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['salary_file_id', 'employee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_file_lines');
    }
};
