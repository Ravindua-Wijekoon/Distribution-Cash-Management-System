<?php

namespace App\Models;

use App\Support\NameNormalizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopAlias extends Model
{
    protected $fillable = ['shop_id', 'alias_text', 'normalized_alias'];

    /** Keep the normalized alias key in sync via a setter mutator (event-proof). */
    public function setAliasTextAttribute(?string $value): void
    {
        $this->attributes['alias_text'] = $value;
        $this->attributes['normalized_alias'] = NameNormalizer::normalize($value);
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }
}
