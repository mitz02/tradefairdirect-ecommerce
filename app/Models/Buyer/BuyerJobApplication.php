<?php

namespace App\Models\Buyer;

use App\Models\VendorJob;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuyerJobApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'buyer_id',
        'job_id',
        'resume_path',
        'selected_files',
        'application_files',
        'cover_letter',
        'application_data',
        'status',
        'rejection_reason',
        'reviewed_at',
    ];

    protected $casts = [
        'application_data' => 'array',
        'selected_files' => 'array',
        'application_files' => 'array',
        'reviewed_at' => 'datetime',
    ];

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'buyer_id');
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(VendorJob::class, 'job_id');
    }
}
