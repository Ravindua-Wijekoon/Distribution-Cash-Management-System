<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        DB::table('tax_types')->insert(
            collect(['VAT', 'PAYE', 'Income Tax', 'NBT', 'WHT', 'Stamp Duty'])
                ->map(fn (string $name) => [
                    'name' => $name,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])->all()
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_types');
    }
};
