<?php

namespace App\Models;

use App\Enums\VehicleExpenseCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One expense (fuel, repair, maintenance, insurance) logged against a vehicle. */
class VehicleExpense extends Model
{
    protected $fillable = ['vehicle_id', 'category', 'amount', 'expense_date', 'notes', 'recorded_by'];

    protected $casts = [
        'category' => VehicleExpenseCategory::class,
        'amount' => 'decimal:2',
        'expense_date' => 'date',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
