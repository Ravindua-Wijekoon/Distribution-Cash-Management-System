<?php

namespace App\Models;

use App\Support\NameNormalizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Shared master of outlets. One record per real-world shop, billed across all
 * dealerships. `normalized_name` is kept in sync with `name` automatically.
 */
class Shop extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'normalized_name', 'address', 'city', 'phone', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Shop names are always stored upper-case, and the normalized matching
     * key is kept in sync with it. Implemented as a setter mutator (not a
     * model event) so it fires even when events are muted — e.g. during
     * seeding with WithoutModelEvents.
     */
    public function setNameAttribute(?string $value): void
    {
        $this->attributes['name'] = $value !== null ? Str::upper(trim($value)) : $value;
        $this->attributes['normalized_name'] = NameNormalizer::normalize($value);
    }

    public function routes(): BelongsToMany
    {
        return $this->belongsToMany(Route::class, 'route_shop')
            ->withPivot('sort_order')
            ->withTimestamps();
    }

    public function aliases(): HasMany
    {
        return $this->hasMany(ShopAlias::class);
    }

    public function cashFormLines(): HasMany
    {
        return $this->hasMany(CashFormLine::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(ShopTransaction::class);
    }

    public function creditPayments(): HasMany
    {
        return $this->hasMany(CreditPayment::class);
    }

    /** Allocations of any credit payment against this shop's transactions. Excludes reversed payments. */
    public function creditPaymentAllocations(): HasManyThrough
    {
        return $this->hasManyThrough(CreditPaymentAllocation::class, ShopTransaction::class)
            ->whereHas('creditPayment', fn ($q) => $q->whereNull('reversed_at'));
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Include soft-deleted shops in route-model binding. A deleted shop can
     * still carry outstanding credit, and its detail page needs to stay
     * reachable from ageing/receivables drill-downs.
     */
    public function resolveRouteBinding($value, $field = null): ?self
    {
        return $this->withTrashed()->where($field ?? $this->getRouteKeyName(), $value)->first();
    }
}
