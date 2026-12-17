<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'dealership_id', 'registration_no', 'name', 'is_active',
        'revenue_licence_expiry_date', 'insurance_expiry_date',
        'last_service_mileage_km', 'next_service_due_mileage_km',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'revenue_licence_expiry_date' => 'date',
        'insurance_expiry_date' => 'date',
        'last_service_mileage_km' => 'integer',
        'next_service_due_mileage_km' => 'integer',
    ];

    public function dealership(): BelongsTo
    {
        return $this->belongsTo(Dealership::class);
    }

    public function cashForms(): HasMany
    {
        return $this->hasMany(CashForm::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(VehicleExpense::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
