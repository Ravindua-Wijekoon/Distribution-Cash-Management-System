<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payment extends Model
{
    protected $fillable = [
        'cash_form_line_id', 'shop_id', 'dealership_id', 'method', 'amount', 'received_date',
    ];

    protected $casts = [
        'method' => PaymentMethod::class,
        'amount' => 'decimal:2',
        'received_date' => 'date',
    ];

    public function line(): BelongsTo
    {
        return $this->belongsTo(CashFormLine::class, 'cash_form_line_id');
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function dealership(): BelongsTo
    {
        return $this->belongsTo(Dealership::class);
    }

    public function chequeDetail(): HasOne
    {
        return $this->hasOne(ChequeDetail::class);
    }
}
