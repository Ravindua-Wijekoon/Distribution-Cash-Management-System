<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** One invoice of stock K.M.S. buys from a dealership's company, paid cash or on credit. */
class Purchase extends Model
{
    protected $fillable = [
        'dealership_id', 'invoice_number', 'method', 'amount',
        'purchased_on', 'payment_status', 'notes', 'recorded_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'purchased_on' => 'date',
    ];

    public function dealership(): BelongsTo
    {
        return $this->belongsTo(Dealership::class);
    }

    /** The current payment for this purchase — a purchase can carry more than one payment row over time (bounced-and-reissued, or reversed-and-repaid), so this always resolves to the latest one. */
    public function payment(): HasOne
    {
        return $this->hasOne(PurchasePayment::class)->latestOfMany();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PurchasePayment::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function scopeOutstandingCredit($query)
    {
        return $query->where('method', 'credit')->where('payment_status', 'unpaid');
    }
}
