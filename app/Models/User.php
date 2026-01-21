<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'address',
        'store_name',
        'store_description',
        'store_logo',
        'wallet_balance',
        'referral_code',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'wallet_balance' => 'decimal:2',
        ];
    }

    // Basic one-to-one relationships to access vendor/logistics profiles
    public function vendor(): HasOne
    {
        return $this->hasOne(Vendor::class, 'user_id');
    }

    public function logisticsUser(): HasOne
    {
        return $this->hasOne(\App\Models\Logistics\LogisticsUser::class, 'user_id');
    }

    public function buyerOrders(): HasMany
    {
        return $this->hasMany(\App\Models\Buyer\BuyerOrder::class, 'buyer_id');
    }

    public function buyerCart(): HasMany
    {
        return $this->hasMany(\App\Models\Buyer\BuyerCart::class, 'buyer_id');
    }

    public function buyerAddresses(): HasMany
    {
        return $this->hasMany(\App\Models\Buyer\BuyerAddress::class, 'buyer_id');
    }

    public function buyerFavorites(): HasMany
    {
        return $this->hasMany(\App\Models\Buyer\BuyerFavorite::class, 'buyer_id');
    }

    public function buyerCompares(): HasMany
    {
        return $this->hasMany(\App\Models\Buyer\BuyerCompare::class, 'buyer_id');
    }

    public function buyerMessages(): HasMany
    {
        return $this->hasMany(\App\Models\Buyer\BuyerMessage::class, 'buyer_id');
    }

    public function buyerNotifications(): HasMany
    {
        return $this->hasMany(\App\Models\Buyer\BuyerNotification::class, 'buyer_id');
    }

    public function buyerJobApplications(): HasMany
    {
        return $this->hasMany(\App\Models\Buyer\BuyerJobApplication::class, 'buyer_id');
    }

    public function buyerWalletTransactions(): HasMany
    {
        return $this->hasMany(\App\Models\Buyer\BuyerWalletTransaction::class, 'buyer_id');
    }

    public function buyerRatings(): HasMany
    {
        return $this->hasMany(\App\Models\Buyer\BuyerRating::class, 'buyer_id');
    }

    public function buyerDisputes(): HasMany
    {
        return $this->hasMany(\App\Models\Buyer\BuyerDispute::class, 'buyer_id');
    }

    public function buyerProductHistories(): HasMany
    {
        return $this->hasMany(\App\Models\Buyer\BuyerProductHistory::class, 'buyer_id');
    }
}

