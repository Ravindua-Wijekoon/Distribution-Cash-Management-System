<?php

namespace App\Models;

use App\Enums\TransactionOutcome;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Append-only ledger row. Never updated in place; post-reconciliation edits
 * append an adjusting row (is_adjustment = true).
 */
class ShopTransaction extends Model
{
    protected $fillable = [
        'shop_id', 'dealership_id', 'route_id', 'cash_form_id', 'cash_form_line_id',
        'transaction_date', 'bill_amount', 'purchased_amount', 'cancelled_amount',
        'cash_amount', 'cheque_amount', 'credit_amount', 'outcome', 'is_adjustment',
    ];

    protected $casts = [
        'outcome' => TransactionOutcome::class,
        'transaction_date' => 'date',
        'is_adjustment' => 'boolean',
        'bill_amount' => 'decimal:2',
        'purchased_amount' => 'decimal:2',
        'cancelled_amount' => 'decimal:2',
        'cash_amount' => 'decimal:2',
        'cheque_amount' => 'decimal:2',
        'credit_amount' => 'decimal:2',
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function dealership(): BelongsTo
    {
        return $this->belongsTo(Dealership::class);
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class);
    }

    public function cashForm(): BelongsTo
    {
        return $this->belongsTo(CashForm::class);
    }

    public function line(): BelongsTo
    {
        return $this->belongsTo(CashFormLine::class, 'cash_form_line_id');
    }

    /** Excludes allocations belonging to a reversed CreditPayment — a reversal must stop counting toward this transaction's balance. */
    public function creditPaymentAllocations(): HasMany
    {
        return $this->hasMany(CreditPaymentAllocation::class)
            ->whereHas('creditPayment', fn ($q) => $q->whereNull('reversed_at'));
    }
}
