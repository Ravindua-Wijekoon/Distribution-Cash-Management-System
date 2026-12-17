<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalaryFileLine extends Model
{
    use HasFactory;

    protected $fillable = ['salary_file_id', 'employee_id', 'wage', 'bonus', 'loan_amount'];

    protected $casts = [
        'wage' => 'decimal:2',
        'bonus' => 'decimal:2',
        'loan_amount' => 'decimal:2',
    ];

    public function salaryFile(): BelongsTo
    {
        return $this->belongsTo(SalaryFile::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function getNetPayAttribute(): float
    {
        return round((float) $this->wage + (float) $this->bonus - (float) $this->loan_amount, 2);
    }
}
