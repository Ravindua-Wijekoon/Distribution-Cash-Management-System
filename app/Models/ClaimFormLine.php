<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClaimFormLine extends Model
{
    use HasFactory;

    protected $fillable = ['claim_form_id', 'claim_type_id', 'amount', 'claimed_amount', 'variance'];

    protected $casts = [
        'amount' => 'decimal:2',
        'claimed_amount' => 'decimal:2',
        'variance' => 'decimal:2',
    ];

    public function claimForm(): BelongsTo
    {
        return $this->belongsTo(ClaimForm::class);
    }

    public function claimType(): BelongsTo
    {
        return $this->belongsTo(ClaimType::class);
    }
}
