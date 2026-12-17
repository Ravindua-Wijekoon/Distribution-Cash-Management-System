<?php

namespace App\Models;

use App\Enums\StatutoryPaymentType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class StatutoryPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'type', 'amount', 'payment_date', 'document_path', 'document_original_name', 'notes', 'recorded_by',
    ];

    protected $casts = [
        'type' => StatutoryPaymentType::class,
        'amount' => 'decimal:2',
        'payment_date' => 'date',
    ];

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function documentUrl(): ?string
    {
        return $this->document_path ? Storage::disk('uploads')->url($this->document_path) : null;
    }
}
