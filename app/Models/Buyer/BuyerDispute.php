<?php

namespace App\Models\Buyer;

use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuyerDispute extends Model
{
    use HasFactory;

    protected $fillable = [
        'buyer_id',
        'order_id',
        'vendor_id',
        'dispute_number',
        'type',
        'subject',
        'description',
        'evidence',
        'status',
        'resolution_notes',
        'refund_amount',
        'resolution_type',
        'resolved_by',
        'resolved_at',
    ];

    protected $casts = [
        'evidence' => 'array',
        'refund_amount' => 'decimal:2',
        'resolved_at' => 'datetime',
    ];

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'buyer_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(BuyerOrder::class, 'order_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function resolvedByAdmin(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Admin::class, 'resolved_by');
    }
}
