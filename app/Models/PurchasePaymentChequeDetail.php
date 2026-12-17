<?php

namespace App\Models;

use App\Enums\ChequeStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Lifecycle of a cheque K.M.S. issues to a dealership's company to settle a purchase. */
class PurchasePaymentChequeDetail extends Model
{
    protected $fillable = [
        'purchase_payment_id', 'cheque_number', 'bank_name', 'branch',
        'claim_date', 'status', 'cleared_date',
    ];

    protected $casts = [
        'status' => ChequeStatus::class,
        'claim_date' => 'date',
        'cleared_date' => 'date',
    ];

    public function purchasePayment(): BelongsTo
    {
        return $this->belongsTo(PurchasePayment::class);
    }

    public function scopeOutstanding($query)
    {
        return $query->where('status', ChequeStatus::Pending->value);
    }
}
