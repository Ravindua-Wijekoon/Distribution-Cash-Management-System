<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** A shop's repayment against previously extended credit, split into allocations FIFO by transaction age. */
class CreditPayment extends Model
{
    protected $fillable = [
        'shop_id', 'dealership_id', 'cash_form_id', 'method', 'amount', 'paid_on', 'notes', 'recorded_by',
        'reversed_at', 'reversed_by', 'reversal_reason',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_on' => 'date',
        'reversed_at' => 'datetime',
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function dealership(): BelongsTo
    {
        return $this->belongsTo(Dealership::class);
    }

    public function cashForm(): BelongsTo
    {
        return $this->belongsTo(CashForm::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(CreditPaymentAllocation::class);
    }

    public function chequeDetail(): HasOne
    {
        return $this->hasOne(CreditPaymentChequeDetail::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function reversedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reversed_by');
    }

    /**
     * Standalone payments (no cash_form_id) have no draft state and are
     * always "final". One recorded from a reconcile screen stays draft —
     * excluded from normal views — until that cash form is completed, since
     * its details can still change up to that point.
     */
    public function scopeFinalized($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('cash_form_id')
                ->orWhereHas('cashForm', fn ($q2) => $q2->where('status', 'closed'));
        });
    }
}
