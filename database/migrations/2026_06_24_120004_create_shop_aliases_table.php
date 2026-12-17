<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * shop_aliases — alternate spellings seen in uploads, mapped to a shop.
 * Powers the import "learning loop": Tier-2 auto-match on previously-resolved text.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained('shops')->cascadeOnDelete();
            $table->string('alias_text');
            $table->string('normalized_alias')->index();
            $table->timestamps();

            $table->unique(['shop_id', 'normalized_alias']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_aliases');
    }
};
