<?php

namespace App\Models\Logistics;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogisticsNotification extends Model
{
    use HasFactory;

    protected $fillable = [
        'logistics_user_id',
        'logistics_order_id',
        'type',
        'title',
        'message',
        'action_url',
        'is_read',
        'read_at',
        'email_sent',
        'sms_sent',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'is_read' => 'boolean',
        'email_sent' => 'boolean',
        'sms_sent' => 'boolean',
        'read_at' => 'datetime',
    ];

    public function logisticsUser(): BelongsTo
    {
        return $this->belongsTo(LogisticsUser::class, 'logistics_user_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(LogisticsOrder::class, 'logistics_order_id');
    }
}
