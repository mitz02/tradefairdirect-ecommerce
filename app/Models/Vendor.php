<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Vendor extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'store_name',
        'store_slug',
        'store_description',
        'store_logo',
        'store_design',
        'accent_color',
        'banner',
        'business_registration_number',
        'tax_id',
        'status',
        'is_verified',
        'wallet_balance',
        'settings',
        'theme_settings',
        // KYC Fields
        'kyc_status',
        'kyc_rejection_reason',
        'kyc_submitted_at',
        'kyc_approved_at',
        'kyc_approved_by',
        'kyc_government_id_type',
        'kyc_government_id_number',
        'kyc_government_id_file',
        'kyc_business_registration_file',
        'kyc_tax_certificate_file',
        'kyc_bank_statement_file',
        'kyc_address_proof_file',
        'kyc_additional_documents',
        'kyc_full_name',
        'kyc_date_of_birth',
        'kyc_nationality',
        'kyc_business_address',
        'kyc_phone_number',
        'kyc_email',
        'kyc_admin_notes',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'wallet_balance' => 'decimal:2',
        'settings' => 'array',
        'theme_settings' => 'array',
        'kyc_additional_documents' => 'array',
        'kyc_date_of_birth' => 'date',
        'kyc_submitted_at' => 'datetime',
        'kyc_approved_at' => 'datetime',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(VendorProduct::class, 'vendor_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(VendorOrder::class, 'vendor_id');
    }

    public function buyerOrders(): HasMany
    {
        return $this->hasMany(\App\Models\Buyer\BuyerOrder::class, 'vendor_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(VendorSubscription::class);
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(VendorSubscription::class, 'vendor_id')
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->latest();
    }

    public function getCurrentSubscription(): ?VendorSubscription
    {
        return $this->activeSubscription;
    }

    public function getProductLimit(): int
    {
        $subscription = $this->getCurrentSubscription();
        if ($subscription && $subscription->package) {
            return $subscription->package->product_limit;
        }
        return 0; // No subscription = no products allowed
    }

    public function getCurrentProductCount(): int
    {
        return $this->products()->count();
    }

    public function canAddMoreProducts(): bool
    {
        // If subscriptions are not enabled by admin, no restriction - vendors can add unlimited products
        $subscriptionRequired = \App\Models\AdminSetting::getValue('admin_settings_features', [
            'enable_vendor_subscriptions' => false
        ])['enable_vendor_subscriptions'] ?? false;
        
        if (!$subscriptionRequired) {
            return true; // No restrictions when subscription is disabled
        }

        $limit = $this->getProductLimit();
        if ($limit === 0) {
            return false; // No subscription or package with 0 limit
        }
        return $this->getCurrentProductCount() < $limit;
    }

    public function coupons(): HasMany
    {
        // vendor_id in vendor_coupons references users.id, not vendors.id
        return $this->hasMany(VendorCoupon::class, 'vendor_id', 'user_id');
    }

    public function earnings(): HasMany
    {
        // vendor_id in vendor_earnings references users.id, not vendors.id
        return $this->hasMany(VendorEarning::class, 'vendor_id', 'user_id');
    }

    public function payoutRequests(): HasMany
    {
        // vendor_id in vendor_payout_requests references users.id
        return $this->hasMany(VendorPayoutRequest::class, 'vendor_id', 'user_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(VendorInvoice::class, 'vendor_id');
    }


    public function productReviews(): HasManyThrough
    {
        return $this->hasManyThrough(
            VendorProductReview::class,
            VendorProduct::class,
            'vendor_id', // Foreign key on vendor_products table
            'product_id', // Foreign key on vendor_product_reviews table
            'id', // Local key on vendors table
            'id' // Local key on vendor_products table
        );
    }

    public function messages(): HasMany
    {
        return $this->hasMany(VendorMessage::class, 'vendor_id');
    }

    public function notifications(): HasMany
    {
        // vendor_id in vendor_notifications references users.id, not vendors.id
        return $this->hasMany(VendorNotification::class, 'vendor_id', 'user_id');
    }

    public function apiKeys(): HasMany
    {
        return $this->hasMany(VendorApiKey::class, 'vendor_id');
    }

    public function bankAccounts(): HasMany
    {
        return $this->hasMany(VendorBankAccount::class, 'vendor_id', 'user_id');
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(VendorJob::class, 'vendor_id');
    }

    public function shippingZones(): HasMany
    {
        return $this->hasMany(VendorShippingZone::class, 'vendor_id');
    }

    public function disputeTickets(): HasMany
    {
        return $this->hasMany(VendorDisputeTicket::class, 'vendor_id');
    }

    public function returnRequests(): HasMany
    {
        return $this->hasMany(VendorReturnRequest::class, 'vendor_id');
    }

    public function promotionDeals(): HasMany
    {
        return $this->hasMany(VendorPromotionDeal::class, 'vendor_id');
    }

    public function categories(): HasMany
    {
        return $this->hasMany(VendorCategory::class, 'vendor_id');
    }

    public function followers(): HasMany
    {
        return $this->hasMany(\App\Models\Vendor\VendorFollower::class);
    }

    public function kycApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kyc_approved_by');
    }
}
