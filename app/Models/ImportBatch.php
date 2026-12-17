<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportBatch extends Model
{
    protected $fillable = [
        'cash_form_id', 'dealership_id', 'route_id', 'form_date', 'original_filename',
        'stored_path', 'row_count', 'matched_count', 'needs_review_count',
        'new_shop_count', 'status', 'parsed_payload', 'error_log', 'uploaded_by',
    ];

    protected $casts = [
        'form_date' => 'date',
        'parsed_payload' => 'array',
    ];

    public function cashForm(): BelongsTo
    {
        return $this->belongsTo(CashForm::class);
    }

    public function dealership(): BelongsTo
    {
        return $this->belongsTo(Dealership::class);
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
