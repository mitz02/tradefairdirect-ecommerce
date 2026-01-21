<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductPromotion extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'vendor_id',
        'duration_type',
        'duration_value',
        'price',
        'starts_at',
        'ends_at',
        'status',
        'payment_reference',
        'payment_status',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(VendorProduct::class, 'product_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }

    /**
     * Check if promotion is currently active
     */
    public function isActive(): bool
    {
        return $this->status === 'active' 
            && $this->starts_at <= now() 
            && $this->ends_at >= now();
    }

    /**
     * Calculate end date based on duration
     */
    public static function calculateEndDate(string $durationType, int $durationValue): \Carbon\Carbon
    {
        if ($durationType === 'week') {
            return now()->addWeeks($durationValue);
        } elseif ($durationType === 'month') {
            return now()->addMonths($durationValue);
        }
        return now()->addWeek(); // Default to 1 week
    }
}
