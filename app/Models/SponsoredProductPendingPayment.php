<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SponsoredProductPendingPayment extends Model
{
    protected $fillable = [
        'vendor_id',
        'product_id',
        'days',
        'amount',
        'transaction_id',
        'payment_method',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(VendorProduct::class, 'product_id');
    }
}
