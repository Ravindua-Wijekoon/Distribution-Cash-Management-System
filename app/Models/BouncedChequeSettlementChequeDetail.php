<?php

namespace App\Models;

use App\Enums\ChequeStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Cheque details + deposit lifecycle for a bounced-cheque settlement made by cheque. */
class BouncedChequeSettlementChequeDetail extends Model
{
    protected $fillable = [
        'bounced_cheque_settlement_id', 'cheque_number', 'bank_name', 'branch',
        'deposit_date', 'status', 'cleared_date',
    ];

    protected $casts = [
        'status' => ChequeStatus::class,
        'deposit_date' => 'date',
        'cleared_date' => 'date',
    ];

    public function settlement(): BelongsTo
    {
        return $this->belongsTo(BouncedChequeSettlement::class, 'bounced_cheque_settlement_id');
    }

    public function scopeOutstanding($query)
    {
        return $query->whereIn('status', [ChequeStatus::Pending->value, ChequeStatus::Deposited->value]);
    }
}
