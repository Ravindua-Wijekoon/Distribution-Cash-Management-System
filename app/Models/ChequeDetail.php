<?php

namespace App\Models;

use App\Enums\ChequeStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class ChequeDetail extends Model
{
    protected $fillable = [
        'payment_id', 'cheque_number', 'bank_name', 'branch',
        'deposit_date', 'status', 'cleared_date',
    ];

    protected $casts = [
        'status' => ChequeStatus::class,
        'deposit_date' => 'date',
        'cleared_date' => 'date',
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function shop(): HasOneThrough
    {
        return $this->hasOneThrough(Shop::class, Payment::class, 'id', 'id', 'payment_id', 'shop_id');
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
