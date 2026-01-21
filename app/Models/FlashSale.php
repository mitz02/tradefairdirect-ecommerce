<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FlashSale extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'status',
    ];

    protected $casts = [
        'status' => 'string',
    ];

    /**
     * Get the flash sale products
     */
    public function products(): HasMany
    {
        return $this->hasMany(FlashSaleProduct::class);
    }

    /**
     * Get approved flash sale products
     */
    public function approvedProducts(): HasMany
    {
        return $this->hasMany(FlashSaleProduct::class)->where('approval_status', 'approved');
    }

    /**
     * Check if flash sale can be shown on frontend
     */
    public function canShowOnFrontend(): bool
    {
        return $this->status === 'active' 
            && !empty($this->title)
            && $this->approvedProducts()->count() > 0;
    }

    /**
     * Get the single flash sale instance
     */
    public static function getInstance(): self
    {
        $flashSale = static::first();
        
        if (!$flashSale) {
            $flashSale = static::create([
                'title' => '',
                'status' => 'paused',
            ]);
        }
        
        return $flashSale;
    }
}
