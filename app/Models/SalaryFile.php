<?php

namespace App\Models;

use App\Enums\SalaryFileStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class SalaryFile extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['year', 'month', 'status', 'closed_at', 'created_by'];

    protected $casts = [
        'year' => 'integer',
        'month' => 'integer',
        'status' => SalaryFileStatus::class,
        'closed_at' => 'datetime',
    ];

    public function lines(): HasMany
    {
        return $this->hasMany(SalaryFileLine::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getLabelAttribute(): string
    {
        return Carbon::createFromDate($this->year, $this->month, 1)->format('F Y');
    }
}
