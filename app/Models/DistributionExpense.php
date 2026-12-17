<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class DistributionExpense extends Model
{
    use HasFactory;

    protected $fillable = [
        'dealership_id', 'distribution_expense_type_id', 'amount', 'expense_date',
        'document_path', 'document_original_name', 'notes', 'recorded_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'expense_date' => 'date',
    ];

    public function dealership(): BelongsTo
    {
        return $this->belongsTo(Dealership::class);
    }

    public function distributionExpenseType(): BelongsTo
    {
        // withTrashed so old expenses still show their type's name even after
        // the type is later soft-deleted from the Expense Types list.
        return $this->belongsTo(DistributionExpenseType::class)->withTrashed();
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
