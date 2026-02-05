<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorEarning extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_id',
        'order_id',
        'buyer_order_id',
        'amount',
        'description',
        'type',
        'commission_rate',
        'commission_amount',
        'status', // 'pending', 'processing', 'paid', 'cancelled'
        'paid_at',
        'payout_method',
        'transaction_id',
        'invoice_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        // vendor_id in vendor_earnings references users.id
        return $this->belongsTo(\App\Models\Vendor::class, 'vendor_id', 'user_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(VendorOrder::class, 'order_id');
    }

    public function buyerOrder(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Buyer\BuyerOrder::class, 'buyer_order_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(\App\Models\VendorInvoice::class, 'invoice_id');
    }
}

