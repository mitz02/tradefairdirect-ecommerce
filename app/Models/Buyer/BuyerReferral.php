<?php

namespace App\Models\Buyer;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuyerReferral extends Model
{
    use HasFactory;

    protected $fillable = [
        'buyer_id',
        'referral_code',
        'referred_user_id',
        'total_referrals',
        'successful_referrals',
        'total_earnings',
        'is_active',
    ];

    protected $casts = [
        'total_referrals' => 'integer',
        'successful_referrals' => 'integer',
        'total_earnings' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'buyer_id');
    }

    public function referredUser(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'referred_user_id');
    }
}
