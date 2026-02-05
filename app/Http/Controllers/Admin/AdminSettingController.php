<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminSetting;
use App\Models\BannerSlot;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminSettingController extends Controller
{
    public function index(): Response
    {
        $jobSettings = \App\Models\AdminJobSetting::getSettings();
        
        // Get all vendor packages for subscription settings
        $packages = \App\Models\VendorPackage::orderBy('sort_order')
            ->orderBy('monthly_price')
            ->get()
            ->map(function ($package) {
                return [
                    'id' => $package->id,
                    'name' => $package->name,
                    'slug' => $package->slug,
                    'description' => $package->description,
                    'monthly_price' => (float) $package->monthly_price,
                    'product_limit' => (int) $package->product_limit,
                    'is_active' => $package->is_active,
                ];
            });
        
        $settings = [
            'platform' => AdminSetting::getValue('admin_settings_platform', [
                'site_name' => config('app.name'),
                'site_email' => config('mail.from.address'),
                'site_phone' => '',
                'site_address' => '',
            ]),
            'payment' => AdminSetting::getValue('admin_settings_payment', [
                'paystack_public_key' => env('PAYSTACK_PUBLIC_KEY', ''),
                'paystack_secret_key' => env('PAYSTACK_SECRET_KEY', ''),
                'paystack_merchant_email' => env('PAYSTACK_MERCHANT_EMAIL', ''),
                'flutterwave_public_key' => env('FLUTTERWAVE_PUBLISHABLE_KEY', ''),
                'flutterwave_secret_key' => env('FLUTTERWAVE_SECRET_KEY', ''),
                'flutterwave_encryption_key' => env('FLUTTERWAVE_ENCRYPTION_KEY', ''),
                'stripe_publishable_key' => env('STRIPE_PUBLISHABLE_KEY', ''),
                'stripe_secret_key' => env('STRIPE_SECRET_KEY', ''),
                'stripe_exchange_rate' => env('STRIPE_NGN_TO_USD_RATE', 1500),
            ]),
            'tax_shipping' => AdminSetting::getValue('admin_settings_tax_shipping', [
                'tax_rate' => 0,
                'default_shipping_cost' => 0,
                'shipping_cost_per_kg' => 500, // Default: ₦500 per kg
            ]),
            'features' => AdminSetting::getValue('admin_settings_features', [
                'enable_reviews' => true,
                'enable_job_postings' => true,
                'enable_coupons' => true,
                'enable_vendor_subscriptions' => false, // Subscription requirement toggle - DEFAULT TO FALSE (hidden by default)
            ]),
            'security' => AdminSetting::getValue('admin_settings_security', [
                'password_min_length' => 8,
                'enable_2fa' => false,
            ]),
            'jobs' => [
                'job_posting_is_paid' => $jobSettings->job_posting_is_paid ?? false,
                'job_posting_price' => $jobSettings->job_posting_price ?? 0.00,
                'max_buyer_files' => $jobSettings->max_buyer_files ?? 5,
                'allowed_file_types' => $jobSettings->allowed_file_types ?? ['pdf', 'doc', 'docx', 'txt'],
                'auto_delete_enabled' => $jobSettings->auto_delete_enabled ?? false,
                'auto_delete_period_value' => $jobSettings->auto_delete_period_value ?? 1,
                'auto_delete_period_unit' => $jobSettings->auto_delete_period_unit ?? 'weeks',
                'flash_sale_min_discount_percentage' => $jobSettings->flash_sale_min_discount_percentage ?? 10.00,
            ],
            'sku' => AdminSetting::getValue('admin_settings_sku', [
                'prefix' => 'TFD',
                'digits' => 13,
            ]),
            'banner_slots' => $this->getBannerSlotsForSettings(),
            'sponsored_product_pricing' => AdminSetting::getValue('admin_settings_sponsored_product_pricing', [
                'tiers' => [
                    ['days' => 7, 'price' => 5000],
                    ['days' => 14, 'price' => 9000],
                    ['days' => 30, 'price' => 15000],
                ],
            ]),
        ];

        return Inertia::render('admin/settings/Index', [
            'settings' => $settings,
            'packages' => $packages,
        ]);
    }

    /**
     * Banner slots with dimension fields for Settings → Banner upload dimensions.
     */
    private function getBannerSlotsForSettings(): array
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('banner_slots')) {
            return [];
        }
        return BannerSlot::orderBy('display_order')
            ->orderBy('name')
            ->get()
            ->map(fn ($slot) => [
                'id' => $slot->id,
                'name' => $slot->name,
                'code' => $slot->code,
                'description' => $slot->description,
                'desktop_width_min' => $slot->desktop_width_min,
                'desktop_width_max' => $slot->desktop_width_max,
                'desktop_height_min' => $slot->desktop_height_min,
                'desktop_height_max' => $slot->desktop_height_max,
                'mobile_width_min' => $slot->mobile_width_min,
                'mobile_width_max' => $slot->mobile_width_max,
                'mobile_height_min' => $slot->mobile_height_min,
                'mobile_height_max' => $slot->mobile_height_max,
                'is_active' => $slot->is_active ?? true,
                'display_order' => $slot->display_order ?? 0,
            ])
            ->values()
            ->all();
    }

    public function updatePlatform(Request $request)
    {
        $validated = $request->validate([
            'site_name' => 'required|string|max:255',
            'site_email' => 'required|email',
            'site_phone' => 'nullable|string|max:20',
            'site_address' => 'nullable|string',
        ]);

        AdminSetting::setValue('admin_settings_platform', $validated);

        return back()->with('success', 'Platform settings updated successfully.');
    }

    public function updatePayment(Request $request)
    {
        $validated = $request->validate([
            'paystack_public_key' => 'nullable|string',
            'paystack_secret_key' => 'nullable|string',
            'paystack_merchant_email' => 'nullable|email',
            'flutterwave_public_key' => 'nullable|string',
            'flutterwave_secret_key' => 'nullable|string',
            'flutterwave_encryption_key' => 'nullable|string',
            'stripe_publishable_key' => 'nullable|string',
            'stripe_secret_key' => 'nullable|string',
            'stripe_exchange_rate' => 'nullable|numeric|min:1',
        ]);

        AdminSetting::setValue('admin_settings_payment', $validated);

        return back()->with('success', 'Payment settings updated successfully.');
    }

    public function updateTaxShipping(Request $request)
    {
        $validated = $request->validate([
            'tax_rate' => 'required|numeric|min:0|max:100',
            'default_shipping_cost' => 'required|numeric|min:0',
            'shipping_cost_per_kg' => 'required|numeric|min:0',
        ]);

        AdminSetting::setValue('admin_settings_tax_shipping', $validated);

        return back()->with('success', 'Tax & Shipping settings updated successfully.');
    }

    public function updateFeatures(Request $request)
    {
        $validated = $request->validate([
            'enable_reviews' => 'boolean',
            'enable_job_postings' => 'boolean',
            'enable_coupons' => 'boolean',
            'enable_vendor_subscriptions' => 'boolean',
        ]);

        // Ensure default is false if not provided
        $validated['enable_vendor_subscriptions'] = $validated['enable_vendor_subscriptions'] ?? false;

        AdminSetting::setValue('admin_settings_features', $validated);

        return back()->with('success', 'Feature settings updated successfully.');
    }

    public function updateSecurity(Request $request)
    {
        $validated = $request->validate([
            'password_min_length' => 'required|integer|min:6|max:20',
            'enable_2fa' => 'boolean',
        ]);

        AdminSetting::setValue('admin_settings_security', $validated);

        return back()->with('success', 'Security settings updated successfully.');
    }

    public function updateSku(Request $request)
    {
        $validated = $request->validate([
            'prefix' => 'required|string|max:10',
            'digits' => 'required|integer|min:6|max:20',
        ]);

        $validated['prefix'] = strtoupper(trim($validated['prefix']));

        AdminSetting::setValue('admin_settings_sku', $validated);

        return back()->with('success', 'SKU settings updated successfully.');
    }

    /**
     * Update sponsored product pricing tiers (days => price). Minimum 7 days.
     */
    public function updateSponsoredProductPricing(Request $request)
    {
        $validated = $request->validate([
            'tiers' => 'required|array|min:1',
            'tiers.*.days' => 'required|integer|min:7|max:365',
            'tiers.*.price' => 'required|numeric|min:0',
        ]);

        // Sort by days and ensure unique days (keep first occurrence)
        $tiers = collect($validated['tiers'])
            ->unique('days')
            ->sortBy('days')
            ->values()
            ->all();

        AdminSetting::setValue('admin_settings_sponsored_product_pricing', ['tiers' => $tiers]);

        return back()->with('success', 'Sponsored product pricing updated successfully.');
    }

    public function updateJobs(Request $request)
    {
        $validated = $request->validate([
            'job_posting_is_paid' => 'required|boolean',
            'job_posting_price' => 'required_if:job_posting_is_paid,true|numeric|min:0',
            'max_buyer_files' => 'required|integer|min:1|max:10',
            'allowed_file_types' => 'nullable|array',
            'allowed_file_types.*' => 'string|max:10',
            'auto_delete_enabled' => 'required|boolean',
            'auto_delete_period_value' => 'required|integer|min:1|max:365',
            'auto_delete_period_unit' => 'required|string|in:days,weeks,months',
        ]);

        $jobSettings = \App\Models\AdminJobSetting::getSettings();
        $jobSettings->update($validated);

        return back()->with('success', 'Job settings updated successfully.');
    }

    public function updateSubscription(Request $request)
    {
        // Accept both boolean and string representations
        $request->merge([
            'enable_vendor_subscriptions' => filter_var(
                $request->input('enable_vendor_subscriptions', false), 
                FILTER_VALIDATE_BOOLEAN, 
                FILTER_NULL_ON_FAILURE
            )
        ]);
        
        $validated = $request->validate([
            'enable_vendor_subscriptions' => 'required|boolean',
            'packages' => 'nullable|array',
            'packages.*.id' => 'required|exists:vendor_packages,id',
            'packages.*.monthly_price' => 'required|numeric|min:0',
            'packages.*.product_limit' => 'required|integer|min:1',
        ]);

        // Get existing features to preserve other settings
        $features = AdminSetting::getValue('admin_settings_features', [
            'enable_reviews' => true,
            'enable_job_postings' => true,
            'enable_coupons' => true,
            'enable_vendor_subscriptions' => false, // DEFAULT TO FALSE
        ]);
        
        // Update subscription requirement toggle - explicitly cast to boolean
        // Always update the value, defaulting to false if not provided
        $newValue = isset($validated['enable_vendor_subscriptions']) 
            ? filter_var($validated['enable_vendor_subscriptions'], FILTER_VALIDATE_BOOLEAN)
            : false;
        
        $features['enable_vendor_subscriptions'] = $newValue;
        
        // Debug logging
        \Log::info('Updating subscription setting', [
            'request_input' => $request->input('enable_vendor_subscriptions'),
            'validated' => $validated['enable_vendor_subscriptions'] ?? 'not set',
            'new_value' => $newValue,
            'old_value' => $features['enable_vendor_subscriptions'] ?? 'not set'
        ]);
            
        // Save the features setting
        AdminSetting::setValue('admin_settings_features', $features);
        
        // Verify it was saved
        $saved = AdminSetting::getValue('admin_settings_features', []);
        \Log::info('Subscription setting saved', [
            'saved_value' => $saved['enable_vendor_subscriptions'] ?? 'not set',
            'expected_value' => $newValue
        ]);

        // Update package prices and product limits if provided
        if (isset($validated['packages']) && is_array($validated['packages'])) {
            foreach ($validated['packages'] as $packageData) {
                $package = \App\Models\VendorPackage::find($packageData['id']);
                if ($package) {
                    $package->update([
                        'monthly_price' => $packageData['monthly_price'],
                        'product_limit' => $packageData['product_limit'],
                    ]);
                }
            }
        }

        return back()->with('success', 'Subscription settings updated successfully.');
    }
}
