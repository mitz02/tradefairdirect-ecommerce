<?php

namespace App\Models\Logistics;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogisticsDispute extends Model
{
    use HasFactory;

    protected $fillable = [
        'logistics_order_id',
        'logistics_user_id',
        'buyer_id',
        'type',
        'status',
        'raised_by',
        'description',
        'evidence_photos',
        'gps_data',
        'chat_logs',
        'resolution_notes',
        'resolution_type',
        'refund_amount',
        'resolved_at',
        'resolved_by',
    ];

    protected $casts = [
        'evidence_photos' => 'array',
        'gps_data' => 'array',
        'chat_logs' => 'array',
        'refund_amount' => 'decimal:2',
        'resolved_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(LogisticsOrder::class, 'logistics_order_id');
    }

    public function logisticsUser(): BelongsTo
    {
        return $this->belongsTo(LogisticsUser::class, 'logistics_user_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
