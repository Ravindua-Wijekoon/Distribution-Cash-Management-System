<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashFormExpense extends Model
{
    protected $fillable = ['cash_form_id', 'description', 'amount'];

    protected $casts = ['amount' => 'decimal:2'];

    public function cashForm(): BelongsTo
    {
        return $this->belongsTo(CashForm::class);
    }
}
