<?php

namespace App\Models\Buyer;

use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuyerMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'buyer_id',
        'order_id',
        'vendor_id',
        'logistics_provider_id',
        'sender_type',
        'message',
        'attachments',
        'is_read',
        'read_at',
        'whatsapp_fallback_url',
    ];

    protected $casts = [
        'attachments' => 'array',
        'is_read' => 'boolean',
        'read_at' => 'datetime',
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

    public function logisticsProvider(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'logistics_provider_id');
    }
}
