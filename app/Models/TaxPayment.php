<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class TaxPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'tax_type_id', 'amount', 'payment_date', 'document_path', 'document_original_name', 'notes', 'recorded_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'date',
    ];

    public function taxType(): BelongsTo
    {
        return $this->belongsTo(TaxType::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function documentUrl(): ?string
    {
        return $this->document_path ? Storage::disk('uploads')->url($this->document_path) : null;
    }
}
