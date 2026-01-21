<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VendorOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_id',
        'buyer_order_id',
        'buyer_id',
        'order_number',
        'customer_name',
        'customer_email',
        'customer_phone',
        'shipping_address',
        'billing_address',
        'subtotal',
        'tax',
        'shipping_cost',
        'discount',
        'total',
        'status', // 'pending', 'processing', 'shipped', 'delivered', 'cancelled', 'returned'
        'payment_status', // 'pending', 'paid', 'refunded'
        'payment_method',
        'tracking_number',
        'shipped_at',
        'delivered_at',
        'notes',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'tax' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'discount' => 'decimal:2',
        'total' => 'decimal:2',
        'shipping_address' => 'array',
        'billing_address' => 'array',
        'shipped_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Vendor::class, 'vendor_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'buyer_id');
    }

    public function buyerOrder(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Buyer\BuyerOrder::class, 'buyer_order_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(VendorOrderItem::class, 'order_id');
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(VendorDisputeTicket::class, 'order_id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(VendorReturnRequest::class, 'order_id');
    }
}

