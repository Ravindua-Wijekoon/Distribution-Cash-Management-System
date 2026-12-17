<?php

namespace App\Models;

use App\Enums\LineStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashFormLine extends Model
{
    use HasFactory;

    protected $fillable = [
        'cash_form_id', 'transferred_from_cash_form_id', 'shop_id', 'line_no', 'section_label', 'parsed_name',
        'bill_amount', 'purchased_amount', 'cancelled_amount', 'cash_amount',
        'cheque_amount', 'credit_amount', 'status', 'note', 'reconciled_at',
    ];

    protected $casts = [
        'status' => LineStatus::class,
        'reconciled_at' => 'datetime',
        'bill_amount' => 'decimal:2',
        'purchased_amount' => 'decimal:2',
        'cancelled_amount' => 'decimal:2',
        'cash_amount' => 'decimal:2',
        'cheque_amount' => 'decimal:2',
        'credit_amount' => 'decimal:2',
    ];

    public function cashForm(): BelongsTo
    {
        return $this->belongsTo(CashForm::class);
    }

    public function transferredFrom(): BelongsTo
    {
        return $this->belongsTo(CashForm::class, 'transferred_from_cash_form_id');
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function chequePayments(): HasMany
    {
        return $this->hasMany(Payment::class)->where('method', 'cheque');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(ShopTransaction::class);
    }

    /** The signed total that should equal the bill amount when balanced. */
    public function settledTotal(): string
    {
        return bcadd(
            bcadd((string) $this->cash_amount, (string) $this->cheque_amount, 2),
            bcadd((string) $this->credit_amount, (string) $this->cancelled_amount, 2),
            2
        );
    }
}
