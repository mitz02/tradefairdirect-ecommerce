<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorPromotionDeal extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_id',
        'name',
        'type', // 'discount', 'bogo', 'free_shipping'
        'discount_value',
        'start_date',
        'end_date',
        'status', // 'active', 'inactive', 'scheduled', 'expired'
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }
}

