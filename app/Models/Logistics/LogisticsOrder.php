<?php

namespace App\Models\Logistics;

use App\Models\Buyer\BuyerOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LogisticsOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'buyer_order_id',
        'logistics_user_id',
        'vehicle_id',
        'order_number',
        'status',
        'pickup_location',
        'delivery_location',
        'estimated_distance_km',
        'actual_distance_km',
        'product_description',
        'estimated_weight_kg',
        'product_images',
        'negotiated_price',
        'platform_fee',
        'logistics_earnings',
        'payment_status',
        'negotiation_notes',
        'price_agreed_at',
        'accepted_at',
        'picked_up_at',
        'in_transit_at',
        'delivered_at',
        'completed_at',
        'gps_coordinates',
        'delivery_notes',
        'delivery_proof_image',
        'rejection_reason',
        'rejected_at',
    ];

    protected $casts = [
        'pickup_location' => 'array',
        'delivery_location' => 'array',
        'product_images' => 'array',
        'gps_coordinates' => 'array',
        'estimated_distance_km' => 'decimal:2',
        'actual_distance_km' => 'decimal:2',
        'estimated_weight_kg' => 'decimal:2',
        'negotiated_price' => 'decimal:2',
        'platform_fee' => 'decimal:2',
        'logistics_earnings' => 'decimal:2',
        'price_agreed_at' => 'datetime',
        'accepted_at' => 'datetime',
        'picked_up_at' => 'datetime',
        'in_transit_at' => 'datetime',
        'delivered_at' => 'datetime',
        'completed_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    public function buyerOrder(): BelongsTo
    {
        return $this->belongsTo(BuyerOrder::class, 'buyer_order_id');
    }

    public function logisticsUser(): BelongsTo
    {
        return $this->belongsTo(LogisticsUser::class, 'logistics_user_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(LogisticsVehicle::class, 'vehicle_id');
    }

    public function rating(): HasMany
    {
        return $this->hasMany(LogisticsRating::class, 'logistics_order_id');
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(LogisticsDispute::class, 'logistics_order_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(LogisticsNotification::class, 'logistics_order_id');
    }
}
