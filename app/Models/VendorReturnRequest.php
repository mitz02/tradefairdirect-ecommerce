<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorReturnRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_id',
        'order_id',
        'buyer_id',
        'buyer_order_id',
        'request_number',
        'customer_name',
        'reason',
        'amount',
        'status', // 'pending', 'approved', 'rejected', 'refunded'
        'requested_at',
        'processed_at',
        'refund_notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'requested_at' => 'datetime',
        'processed_at' => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Vendor::class, 'vendor_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(VendorOrder::class, 'order_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'buyer_id');
    }

    public function buyerOrder(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Buyer\BuyerOrder::class, 'buyer_order_id');
    }
}

