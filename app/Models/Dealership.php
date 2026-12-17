<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A dealership IS a brand (e.g. Manchee) — one of K.M.S.'s distribution arms.
 */
class Dealership extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'code', 'grace_period_days', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
        'grace_period_days' => 'integer',
    ];

    public function routes(): HasMany
    {
        return $this->hasMany(Route::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function cashForms(): HasMany
    {
        return $this->hasMany(CashForm::class);
    }

    public function shopTransactions(): HasMany
    {
        return $this->hasMany(ShopTransaction::class);
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function distributionExpenses(): HasMany
    {
        return $this->hasMany(DistributionExpense::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
