<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** One repayment (of possibly several) toward settling a bounced cheque. */
class BouncedChequeSettlement extends Model
{
    protected $fillable = [
        'cheque_detail_id', 'credit_payment_cheque_detail_id', 'shop_id', 'dealership_id',
        'method', 'amount', 'paid_on', 'notes', 'recorded_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_on' => 'date',
    ];

    /** The original bounced bill-line cheque this settlement pays toward, if that's the source. */
    public function originalChequeDetail(): BelongsTo
    {
        return $this->belongsTo(ChequeDetail::class, 'cheque_detail_id');
    }

    /** The original bounced credit-repayment cheque this settlement pays toward, if that's the source. */
    public function originalCreditPaymentChequeDetail(): BelongsTo
    {
        return $this->belongsTo(CreditPaymentChequeDetail::class, 'credit_payment_cheque_detail_id');
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function dealership(): BelongsTo
    {
        return $this->belongsTo(Dealership::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** The cheque used to pay THIS settlement, when method is 'cheque'. */
    public function chequeDetail(): HasOne
    {
        return $this->hasOne(BouncedChequeSettlementChequeDetail::class);
    }
}
