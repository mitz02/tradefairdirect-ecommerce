<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlashSaleProduct extends Model
{
    use HasFactory;

    protected $fillable = [
        'flash_sale_id',
        'product_id',
        'flash_sale_price',
        'original_price',
        'discount_percentage',
        'quantity_allocated',
        'quantity_sold',
        'start_time',
        'end_time',
        'approval_status',
        'rejection_reason',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'flash_sale_price' => 'decimal:2',
        'original_price' => 'decimal:2',
        'discount_percentage' => 'decimal:2',
        'quantity_allocated' => 'integer',
        'quantity_sold' => 'integer',
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'approved_at' => 'datetime',
    ];

    /**
     * Get the flash sale
     */
    public function flashSale(): BelongsTo
    {
        return $this->belongsTo(FlashSale::class);
    }

    /**
     * Get the product
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(VendorProduct::class, 'product_id');
    }

    /**
     * Get the admin who approved this
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'approved_by');
    }

    /**
     * Check if product has available stock
     */
    public function hasStock(): bool
    {
        return $this->quantity_sold < $this->quantity_allocated;
    }

    /**
     * Get remaining quantity
     */
    public function getRemainingQuantity(): int
    {
        return max(0, $this->quantity_allocated - $this->quantity_sold);
    }

    /**
     * Check if this product can be shown on frontend
     */
    public function canShowOnFrontend(): bool
    {
        return $this->approval_status === 'approved'
            && $this->flashSale
            && $this->flashSale->canShowOnFrontend()
            && $this->hasStock()
            && $this->product
            && $this->product->approval_status === 'approved';
    }
}
