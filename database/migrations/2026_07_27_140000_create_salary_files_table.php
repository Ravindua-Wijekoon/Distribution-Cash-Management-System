<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * salary_files — one payroll record per calendar month (e.g. "July 2026"),
 * containing per-employee salary_file_lines. Purely a record, no
 * open/closed workflow like claim_forms.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salary_files', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['year', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_files');
    }
};
