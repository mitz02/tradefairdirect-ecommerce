<?php

namespace App\Models\Buyer;

use App\Models\Vendor;
use App\Models\VendorProduct;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BuyerOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'buyer_id',
        'guest_token',
        'guest_email',
        'guest_phone',
        'guest_name',
        'tracking_token',
        'vendor_id',
        'logistics_provider_id',
        'order_number',
        'shipping_address',
        'delivery_lat',
        'delivery_lng',
        'distance_km',
        'estimated_delivery_time',
        'billing_address',
        'subtotal',
        'tax',
        'shipping_cost',
        'negotiated_delivery_fee',
        'discount',
        'coupon_id',
        'coupon_discount',
        'total',
        'status',
        'payment_status',
        'payment_method',
        'transaction_id',
        'delivery_notes',
        'buyer_notes',
        'delivered_at',
        'vendor_delivery_status',
        'vendor_delivered_at',
        'platform_verified_at',
        'vendor_delivery_notes',
        'platform_verification_notes',
        'verified_by',
    ];

    protected $casts = [
        'shipping_address' => 'array',
        'billing_address' => 'array',
        'delivery_lat' => 'decimal:8',
        'delivery_lng' => 'decimal:8',
        'distance_km' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'tax' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'negotiated_delivery_fee' => 'decimal:2',
        'discount' => 'decimal:2',
        'coupon_discount' => 'decimal:2',
        'total' => 'decimal:2',
        'delivered_at' => 'datetime',
        'vendor_delivered_at' => 'datetime',
        'platform_verified_at' => 'datetime',
    ];

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'buyer_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function logisticsProvider(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'logistics_provider_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BuyerOrderItem::class, 'order_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(BuyerMessage::class, 'order_id');
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(BuyerRating::class, 'order_id');
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(BuyerDispute::class, 'order_id');
    }

    public function returnRequests(): HasMany
    {
        return $this->hasMany(\App\Models\VendorReturnRequest::class, 'buyer_order_id');
    }

    public function vendorOrder(): HasOne
    {
        return $this->hasOne(\App\Models\VendorOrder::class, 'buyer_order_id');
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(BuyerWalletTransaction::class, 'order_id');
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(\App\Models\VendorCoupon::class, 'coupon_id');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(BuyerOrderInvoice::class, 'order_id');
    }

    /**
     * Get guest session if order is from guest
     */
    public function guestSession(): BelongsTo
    {
        return $this->belongsTo(\App\Models\GuestSession::class, 'guest_token', 'guest_token');
    }

    /**
     * Check if order is from guest
     */
    public function isGuestOrder(): bool
    {
        return !empty($this->guest_token) && empty($this->buyer_id);
    }

    /**
     * Generate a secure tracking token for guest orders
     */
    public static function generateTrackingToken(): string
    {
        return hash('sha256', \Illuminate\Support\Str::random(40) . '_' . time() . '_' . uniqid());
    }

    /**
     * Get customer email (from buyer or guest)
     */
    public function getCustomerEmail(): ?string
    {
        if ($this->buyer_id && $this->buyer) {
            return $this->buyer->email;
        }
        return $this->guest_email;
    }

    /**
     * Get customer phone (from buyer or guest)
     */
    public function getCustomerPhone(): ?string
    {
        if ($this->buyer_id && $this->buyer) {
            return $this->buyer->phone;
        }
        return $this->guest_phone;
    }

    /**
     * Get customer name (from buyer or guest)
     */
    public function getCustomerName(): ?string
    {
        if ($this->buyer_id && $this->buyer) {
            return $this->buyer->name;
        }
        return $this->guest_name;
    }
}
