<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorPackage;
use App\Models\VendorSubscription;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Carbon\Carbon;

class VendorSubscriptionController extends Controller
{
    public function index(): Response|RedirectResponse
    {
        // STRICT CHECK: If subscription requirement is disabled, redirect immediately
        $subscriptionRequired = \App\Models\AdminSetting::getValue('admin_settings_features', [
            'enable_vendor_subscriptions' => false
        ])['enable_vendor_subscriptions'] ?? false;
        
        // Enforce: If subscription is not required, block access completely
        if (!$subscriptionRequired) {
            return redirect()->route('vendor.dashboard')
                ->with('info', 'Subscription feature is disabled. You can add products without restrictions.');
        }
        
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }

        // Get current active subscription
        $currentSubscription = $vendor->activeSubscription()
            ->with('package')
            ->first();

        // Get all available packages
        $availablePackages = VendorPackage::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('monthly_price')
            ->get()
            ->map(function ($package) {
                return [
                    'id' => $package->id,
                    'name' => $package->name,
                    'slug' => $package->slug,
                    'description' => $package->description,
                    'monthly_price' => (float) $package->monthly_price,
                    'product_limit' => $package->product_limit,
                    'features' => $package->features ?? [],
                ];
            });

        // Format current subscription data
        $currentPlan = null;
        if ($currentSubscription && $currentSubscription->package) {
            $package = $currentSubscription->package;
            $currentPlan = [
                'id' => $package->id,
                'name' => $package->name,
                'monthly_price' => (float) $package->monthly_price,
                'product_limit' => $package->product_limit,
                'features' => $package->features ?? [],
                'expires_at' => $currentSubscription->expires_at?->format('F d, Y'),
                'status' => $currentSubscription->status,
            ];
        }

        // Get vendor's current product count
        $currentProductCount = $vendor->getCurrentProductCount();
        $productLimit = $vendor->getProductLimit();

        return Inertia::render('vendor/subscription/Index', [
            'currentPlan' => $currentPlan,
            'availablePackages' => $availablePackages,
            'currentProductCount' => $currentProductCount,
            'productLimit' => $productLimit,
        ]);
    }

    public function subscribe(Request $request): RedirectResponse
    {
        // STRICT CHECK: Block subscription if feature is disabled
        $subscriptionRequired = \App\Models\AdminSetting::getValue('admin_settings_features', [
            'enable_vendor_subscriptions' => false
        ])['enable_vendor_subscriptions'] ?? false;
        
        if (!$subscriptionRequired) {
            return redirect()->route('vendor.dashboard')
                ->with('error', 'Subscription feature is disabled.');
        }
        
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }

        $validated = $request->validate([
            'package_id' => 'required|exists:vendor_packages,id',
            'payment_method' => 'nullable|string',
            'transaction_id' => 'nullable|string',
        ]);

        $package = VendorPackage::findOrFail($validated['package_id']);

        if (!$package->is_active) {
            return back()->withErrors(['package_id' => 'This package is not available.']);
        }

        // Check if vendor already has an active subscription
        $activeSubscription = $vendor->activeSubscription()->first();
        
        if ($activeSubscription) {
            // Cancel current subscription
            $activeSubscription->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
            ]);
        }

        // Calculate dates - monthly subscription
        $startsAt = now();
        $expiresAt = now()->addMonth();

        // Create new subscription
        $subscription = VendorSubscription::create([
            'vendor_id' => $vendor->id,
            'package_id' => $package->id,
            'status' => 'pending', // Will be activated after payment confirmation
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
            'amount_paid' => $package->monthly_price,
            'payment_method' => $validated['payment_method'] ?? 'manual',
            'transaction_id' => $validated['transaction_id'] ?? null,
        ]);

        // For now, activate immediately (in production, this would be after payment confirmation)
        $subscription->update(['status' => 'active']);

        return redirect()->route('vendor.subscription.index')
            ->with('success', "Successfully subscribed to {$package->name} package!");
    }

    public function cancel(Request $request): RedirectResponse
    {
        // STRICT CHECK: Block cancellation if feature is disabled
        $subscriptionRequired = \App\Models\AdminSetting::getValue('admin_settings_features', [
            'enable_vendor_subscriptions' => false
        ])['enable_vendor_subscriptions'] ?? false;
        
        if (!$subscriptionRequired) {
            return redirect()->route('vendor.dashboard')
                ->with('error', 'Subscription feature is disabled.');
        }
        
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }

        $subscription = $vendor->activeSubscription()->first();
        
        if (!$subscription) {
            return back()->with('error', 'No active subscription found.');
        }

        $subscription->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
        ]);

        return back()->with('success', 'Subscription cancelled successfully.');
    }
}
