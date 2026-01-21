<?php

namespace App\Models\Logistics;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogisticsRating extends Model
{
    use HasFactory;

    protected $fillable = [
        'logistics_order_id',
        'buyer_id',
        'logistics_user_id',
        'rating',
        'review',
        'speed_rating',
        'professionalism_rating',
        'communication_rating',
        'review_highlights',
        'review_images',
        'is_visible',
    ];

    protected $casts = [
        'review_highlights' => 'array',
        'review_images' => 'array',
        'is_visible' => 'boolean',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(LogisticsOrder::class, 'logistics_order_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function logisticsUser(): BelongsTo
    {
        return $this->belongsTo(LogisticsUser::class, 'logistics_user_id');
    }
}
