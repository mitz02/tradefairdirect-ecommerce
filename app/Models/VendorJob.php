<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VendorJob extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_id',
        'title',
        'department',
        'location',
        'description',
        'status', // 'open', 'closed'
        'approval_status', // 'pending', 'approved', 'rejected'
        'rejection_reason',
        'approved_at',
        'is_paid',
        'posting_price',
        'payment_reference',
        'payment_status',
        'required_file_types',
        'applicants_count',
        'salary_type',
        'salary_amount',
        'salary_min',
        'salary_max',
        'salary_currency',
    ];

    protected $casts = [
        'applicants_count' => 'integer',
        'is_paid' => 'boolean',
        'payment_status' => 'boolean',
        'posting_price' => 'decimal:2',
        'required_file_types' => 'array',
        'approved_at' => 'datetime',
        'salary_amount' => 'decimal:2',
        'salary_min' => 'decimal:2',
        'salary_max' => 'decimal:2',
    ];

    public function vendor(): BelongsTo
    {
        // vendor_id in vendor_jobs references users.id, so we need to go through User to get Vendor
        return $this->belongsTo(\App\Models\Vendor::class, 'vendor_id', 'user_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(\App\Models\Buyer\BuyerJobApplication::class, 'job_id');
    }
}

