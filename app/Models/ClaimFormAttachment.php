<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ClaimFormAttachment extends Model
{
    use HasFactory;

    protected $fillable = ['claim_form_id', 'file_path', 'original_name', 'uploaded_by'];

    public function claimForm(): BelongsTo
    {
        return $this->belongsTo(ClaimForm::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function url(): string
    {
        return Storage::disk('uploads')->url($this->file_path);
    }

    public function extension(): string
    {
        return strtolower(pathinfo($this->original_name, PATHINFO_EXTENSION));
    }
}
