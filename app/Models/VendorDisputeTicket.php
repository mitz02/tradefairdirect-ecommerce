<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorDisputeTicket extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_id',
        'order_id',
        'buyer_id',
        'buyer_order_id',
        'ticket_number',
        'subject',
        'description',
        'status', // 'open', 'in_progress', 'resolved', 'closed'
        'priority', // 'low', 'medium', 'high', 'urgent'
        'resolved_at',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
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

