<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerOrder;
use App\Models\Buyer\BuyerRating;
use App\Models\ShippingSetting;
use App\Models\VendorProductReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class VendorRatingsController extends Controller
{
    public function index(): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        // Get vendor ratings (from BuyerRating with rating_type='vendor')
        $vendorRatings = BuyerRating::where('vendor_id', $vendor->id)
            ->where('rating_type', 'vendor')
            ->when(Schema::hasColumn('buyer_ratings', 'is_visible'), function ($q) {
                $q->where('is_visible', true);
            })
            ->with('buyer')
            ->latest()
            ->get();

        // Calculate overall rating from vendor ratings (buyers rating the store)
        $overallRating = $vendorRatings->avg('rating') ?? 0;
        $totalReviews = $vendorRatings->count();
        
        // Rating distribution from actual vendor ratings
        $ratingDistribution = [
            5 => $vendorRatings->where('rating', 5)->count(),
            4 => $vendorRatings->where('rating', 4)->count(),
            3 => $vendorRatings->where('rating', 3)->count(),
            2 => $vendorRatings->where('rating', 2)->count(),
            1 => $vendorRatings->where('rating', 1)->count(),
        ];

        // Get product reviews count from database
        $productReviewsCount = VendorProductReview::whereHas('product', function ($query) use ($vendor) {
            $query->where('vendor_id', $vendor->id);
        })
            ->where('is_approved', true)
            ->count();

        // Calculate on-time shipping rate from actual order data
        $onTimeShippingRate = $this->calculateOnTimeShippingRate($vendor);

        // Customer satisfaction: % of 4-5 star ratings
        $customerSatisfaction = $totalReviews > 0
            ? (($ratingDistribution[5] + $ratingDistribution[4]) / $totalReviews) * 100
            : 0;

        // Pass individual ratings for display
        $vendorRatingsList = $vendorRatings->map(function ($rating) {
            return [
                'id' => $rating->id,
                'rating' => $rating->rating,
                'review' => $rating->review,
                'created_at' => $rating->created_at?->toISOString(),
                'is_verified_purchase' => $rating->is_verified_purchase ?? false,
                'buyer' => $rating->buyer ? [
                    'id' => $rating->buyer->id,
                    'name' => $rating->buyer->name ?? 'Anonymous',
                ] : ['id' => null, 'name' => 'Anonymous'],
            ];
        })->values();

        return Inertia::render('vendor/reviews/VendorRatings', [
            'overallRating' => round($overallRating, 1),
            'totalReviews' => $totalReviews,
            'productReviewsCount' => $productReviewsCount,
            'onTimeShippingRate' => round($onTimeShippingRate, 1),
            'customerSatisfaction' => round($customerSatisfaction, 1),
            'ratingDistribution' => $ratingDistribution,
            'vendorRatings' => $vendorRatingsList,
        ]);
    }

    /**
     * Calculate on-time shipping rate from delivered orders
     */
    private function calculateOnTimeShippingRate($vendor): float
    {
        $deliveredOrders = BuyerOrder::where('vendor_id', $vendor->id)
            ->whereIn('status', ['delivered', 'completed'])
            ->whereNotNull('delivered_at')
            ->get();

        if ($deliveredOrders->isEmpty()) {
            return 0;
        }

        $maxDays = 14; // Default max expected delivery window
        if (Schema::hasTable('shipping_settings')) {
            $setting = ShippingSetting::first();
            if ($setting && isset($setting->estimated_delivery_days_max)) {
                $maxDays = (int) $setting->estimated_delivery_days_max ?: 14;
            }
        }

        $onTimeCount = 0;
        foreach ($deliveredOrders as $order) {
            $expectedBy = $order->created_at->copy()->addDays($maxDays);
            if ($order->delivered_at && $order->delivered_at <= $expectedBy) {
                $onTimeCount++;
            }
        }

        return ($onTimeCount / $deliveredOrders->count()) * 100;
    }
}

