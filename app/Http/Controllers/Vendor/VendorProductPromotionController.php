<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\ProductPromotion;
use App\Models\VendorProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class VendorProductPromotionController extends Controller
{
    public function index(): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        if (!$vendor) {
            $vendor = \App\Models\Vendor::create([
                'user_id' => $user->id,
                'store_name' => $user->store_name ?? 'My Store',
                'store_description' => $user->store_description ?? null,
                'status' => 'active',
                'is_verified' => false,
                'wallet_balance' => 0,
            ]);
        }

        $promotions = ProductPromotion::where('vendor_id', $user->id)
            ->with('product')
            ->latest()
            ->paginate(15);

        return Inertia::render('vendor/promotions/Index', [
            'promotions' => $promotions,
        ]);
    }

    public function create($productId): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        if (!$vendor) {
            $vendor = \App\Models\Vendor::create([
                'user_id' => $user->id,
                'store_name' => $user->store_name ?? 'My Store',
                'store_description' => $user->store_description ?? null,
                'status' => 'active',
                'is_verified' => false,
                'wallet_balance' => 0,
            ]);
        }

        $product = VendorProduct::where('id', $productId)
            ->where('vendor_id', $vendor->id)
            ->firstOrFail();

        // Get available pricing tiers
        $pricingTiers = DB::table('promotion_pricing_settings')
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get();

        return Inertia::render('vendor/promotions/Create', [
            'product' => $product,
            'pricingTiers' => $pricingTiers,
        ]);
    }

    public function store(Request $request, $productId)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        if (!$vendor) {
            $vendor = \App\Models\Vendor::create([
                'user_id' => $user->id,
                'store_name' => $user->store_name ?? 'My Store',
                'store_description' => $user->store_description ?? null,
                'status' => 'active',
                'is_verified' => false,
                'wallet_balance' => 0,
            ]);
        }

        $product = VendorProduct::where('id', $productId)
            ->where('vendor_id', $vendor->id)
            ->firstOrFail();

        $validated = $request->validate([
            'duration_type' => 'required|in:week,month',
            'duration_value' => 'required|integer|min:1',
        ]);

        // Get pricing from settings
        $pricing = DB::table('promotion_pricing_settings')
            ->where('duration_type', $validated['duration_type'])
            ->where('duration_value', $validated['duration_value'])
            ->where('is_active', true)
            ->first();

        if (!$pricing) {
            return back()->withErrors(['error' => 'Selected pricing tier is not available.']);
        }

        // Check if product already has active promotion
        $activePromotion = ProductPromotion::where('product_id', $productId)
            ->where('status', 'active')
            ->where('ends_at', '>=', now())
            ->first();

        if ($activePromotion) {
            return back()->withErrors(['error' => 'This product already has an active promotion.']);
        }

        // Calculate dates
        $startsAt = now();
        $endsAt = ProductPromotion::calculateEndDate($validated['duration_type'], $validated['duration_value']);

        // Create promotion with pending payment
        $promotion = ProductPromotion::create([
            'product_id' => $productId,
            'vendor_id' => $user->id,
            'duration_type' => $validated['duration_type'],
            'duration_value' => $validated['duration_value'],
            'price' => $pricing->price,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => 'pending',
            'payment_status' => 'pending',
        ]);

        // TODO: Redirect to payment page (Flutterwave/Stripe)
        // For now, simulate payment success
        $promotion->update([
            'payment_status' => 'paid',
            'status' => 'active',
            'payment_reference' => 'PROMO-' . strtoupper(\Illuminate\Support\Str::random(12)),
        ]);

        return redirect()->route('vendor.promotions.index')
            ->with('success', 'Product promotion activated successfully!');
    }
}
