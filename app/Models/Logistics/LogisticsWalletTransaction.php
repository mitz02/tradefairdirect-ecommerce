<?php

namespace App\Models\Logistics;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogisticsWalletTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'logistics_user_id',
        'logistics_order_id',
        'type',
        'status',
        'amount',
        'balance_before',
        'balance_after',
        'description',
        'reference',
        'metadata',
        'withdrawal_method',
        'bank_account_name',
        'bank_account_number',
        'bank_name',
        'processed_at',
        'processed_by',
    ];

    protected $casts = [
        'metadata' => 'array',
        'amount' => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'processed_at' => 'datetime',
    ];

    public function logisticsUser(): BelongsTo
    {
        return $this->belongsTo(LogisticsUser::class, 'logistics_user_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(LogisticsOrder::class, 'logistics_order_id');
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
