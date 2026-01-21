<?php

namespace App\Models\Logistics;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogisticsReferral extends Model
{
    use HasFactory;

    protected $fillable = [
        'logistics_user_id',
        'referral_code',
        'referral_link',
        'total_referrals',
        'successful_referrals',
        'pending_referrals',
        'total_earnings',
        'pending_earnings',
        'is_active',
    ];

    protected $casts = [
        'total_earnings' => 'decimal:2',
        'pending_earnings' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function logisticsUser(): BelongsTo
    {
        return $this->belongsTo(LogisticsUser::class, 'logistics_user_id');
    }
}
