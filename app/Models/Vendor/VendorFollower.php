<?php

namespace App\Models\Vendor;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorFollower extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_id',
        'buyer_id',
        'notify_new_products',
        'notify_discounts',
        'notify_updates',
    ];

    protected $casts = [
        'notify_new_products' => 'boolean',
        'notify_discounts' => 'boolean',
        'notify_updates' => 'boolean',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }
}
