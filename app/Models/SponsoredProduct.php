<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SponsoredProduct extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'vendor_id',
        'start_date',
        'end_date',
        'days',
        'amount_paid',
        'payment_reference',
        'position',
        'is_active',
        'approval_status',
        'clicks',
        'impressions',
        'created_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
        'clicks' => 'integer',
        'impressions' => 'integer',
        'amount_paid' => 'decimal:2',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(VendorProduct::class, 'product_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    /**
     * Whether this sponsorship is currently active: approved (or admin-created), within date range, and not deactivated.
     */
    public function isActive(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        $approved = $this->approval_status === 'approved' || ($this->created_by && !$this->vendor_id);
        if (!$approved) {
            return false;
        }

        $now = now();
        return $now->gte($this->start_date) && $now->lte($this->end_date);
    }

    public function scopeApprovedOrAdminCreated($query)
    {
        return $query->where(function ($q) {
            $q->where('approval_status', 'approved')
                ->orWhereNull('approval_status')
                ->orWhere(function ($q2) {
                    $q2->whereNotNull('created_by')->whereNull('vendor_id');
                });
        });
    }

    public function scopeCurrentlyActive($query)
    {
        return $query->where('is_active', true)
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->where(function ($q) {
                $q->where('approval_status', 'approved')
                    ->orWhereNull('approval_status')
                    ->orWhere(function ($q2) {
                        $q2->whereNotNull('created_by')->whereNull('vendor_id');
                    });
            });
    }

    public function incrementClicks()
    {
        $this->increment('clicks');
    }

    public function incrementImpressions()
    {
        $this->increment('impressions');
    }
}

