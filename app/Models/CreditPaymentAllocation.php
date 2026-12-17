<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** How much of a CreditPayment was applied to a specific shop_transactions row. */
class CreditPaymentAllocation extends Model
{
    protected $fillable = ['credit_payment_id', 'shop_transaction_id', 'amount'];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function creditPayment(): BelongsTo
    {
        return $this->belongsTo(CreditPayment::class);
    }

    public function shopTransaction(): BelongsTo
    {
        return $this->belongsTo(ShopTransaction::class);
    }
}
