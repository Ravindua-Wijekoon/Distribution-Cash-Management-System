<?php

namespace App\Models;

use App\Enums\CashFormStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CashForm extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'dealership_id', 'route_id', 'vehicle_id', 'form_date', 'reference_no',
        'source_filename', 'status', 'closed_at', 'total_billed', 'total_cash', 'total_cheque',
        'total_credit', 'total_cancelled', 'created_by',
    ];

    protected $casts = [
        'form_date' => 'date',
        'status' => CashFormStatus::class,
        'closed_at' => 'datetime',
        'total_billed' => 'decimal:2',
        'total_cash' => 'decimal:2',
        'total_cheque' => 'decimal:2',
        'total_credit' => 'decimal:2',
        'total_cancelled' => 'decimal:2',
    ];

    public function dealership(): BelongsTo
    {
        return $this->belongsTo(Dealership::class);
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(CashFormLine::class)->orderBy('line_no');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(ShopTransaction::class);
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(CashFormDeposit::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(CashFormExpense::class);
    }

    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class, 'id', 'cash_form_id');
    }
}
