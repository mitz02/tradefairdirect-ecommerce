<?php

namespace App\Models\Logistics;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LogisticsUser extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'phone',
        'email',
        'phone_verified_at',
        'status',
        'government_id_type',
        'government_id_number',
        'government_id_file',
        'profile_photo',
        'vehicle_documents',
        'delivery_coverage',
        'wallet_balance',
        'pending_balance',
        'withdrawable_balance',
        'total_deliveries',
        'completed_deliveries',
        'cancelled_deliveries',
        'success_rate',
        'average_rating',
        'ranking_position',
        'is_online',
        'accepting_orders',
        'settings',
        'admin_notes',
        'approved_at',
        'approved_by',
    ];

    protected $casts = [
        'vehicle_documents' => 'array',
        'settings' => 'array',
        'wallet_balance' => 'decimal:2',
        'pending_balance' => 'decimal:2',
        'withdrawable_balance' => 'decimal:2',
        'success_rate' => 'decimal:2',
        'average_rating' => 'decimal:2',
        'is_online' => 'boolean',
        'accepting_orders' => 'boolean',
        'phone_verified_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(LogisticsVehicle::class, 'logistics_user_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(LogisticsOrder::class, 'logistics_user_id');
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(LogisticsWalletTransaction::class, 'logistics_user_id');
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(LogisticsRating::class, 'logistics_user_id');
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(LogisticsDispute::class, 'logistics_user_id');
    }

    public function referral(): HasMany
    {
        return $this->hasMany(LogisticsReferral::class, 'logistics_user_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(LogisticsNotification::class, 'logistics_user_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
