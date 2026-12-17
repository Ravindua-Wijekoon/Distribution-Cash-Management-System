<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashFormDeposit extends Model
{
    protected $fillable = ['cash_form_id', 'amount', 'bank', 'reference', 'note'];

    protected $casts = ['amount' => 'decimal:2'];

    public function cashForm(): BelongsTo
    {
        return $this->belongsTo(CashForm::class);
    }
}
