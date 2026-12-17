<?php

namespace App\Models;

use App\Enums\ChequeStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Cheque details + deposit lifecycle for a credit repayment made by cheque. */
class CreditPaymentChequeDetail extends Model
{
    protected $fillable = [
        'credit_payment_id', 'cheque_number', 'bank_name', 'branch',
        'deposit_date', 'status', 'cleared_date',
    ];

    protected $casts = [
        'status' => ChequeStatus::class,
        'deposit_date' => 'date',
        'cleared_date' => 'date',
    ];

    public function creditPayment(): BelongsTo
    {
        return $this->belongsTo(CreditPayment::class);
    }

    /** Repayments recorded toward settling this cheque, once it has bounced. */
    public function settlements(): HasMany
    {
        return $this->hasMany(BouncedChequeSettlement::class);
    }

    public function scopeOutstanding($query)
    {
        return $query->whereIn('status', [ChequeStatus::Pending->value, ChequeStatus::Deposited->value]);
    }
}
