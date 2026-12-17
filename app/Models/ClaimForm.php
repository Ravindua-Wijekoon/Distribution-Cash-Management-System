<?php

namespace App\Models;

use App\Enums\ClaimFormStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClaimForm extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['dealership_id', 'date_from', 'date_to', 'status', 'closed_at', 'created_by'];

    protected $casts = [
        'date_from' => 'date',
        'date_to' => 'date',
        'status' => ClaimFormStatus::class,
        'closed_at' => 'datetime',
    ];

    public function dealership(): BelongsTo
    {
        return $this->belongsTo(Dealership::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(ClaimFormLine::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ClaimFormAttachment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** e.g. "Manchee Claims for 01 Jul 2026 - 15 Jul 2026". */
    public function getLabelAttribute(): string
    {
        return "{$this->dealership?->name} Claims for {$this->date_from->format('d M Y')} - {$this->date_to->format('d M Y')}";
    }
}
