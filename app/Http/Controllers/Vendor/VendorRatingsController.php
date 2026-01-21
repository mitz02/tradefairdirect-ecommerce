<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerRating;
use App\Models\VendorProductReview;
use Illuminate\Http\Request;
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
            ->where('is_visible', true)
            ->with('buyer')
            ->get();

        // Calculate overall rating
        $overallRating = $vendorRatings->avg('rating') ?? 0;
        $totalReviews = $vendorRatings->count();
        
        // Rating distribution
        $ratingDistribution = [
            5 => $vendorRatings->where('rating', 5)->count(),
            4 => $vendorRatings->where('rating', 4)->count(),
            3 => $vendorRatings->where('rating', 3)->count(),
            2 => $vendorRatings->where('rating', 2)->count(),
            1 => $vendorRatings->where('rating', 1)->count(),
        ];

        // Get product reviews count
        $productReviewsCount = VendorProductReview::whereHas('product', function ($query) use ($vendor) {
            $query->where('vendor_id', $vendor->id);
        })
            ->where('is_approved', true)
            ->count();

        // Calculate on-time shipping rate (mock - would need order data)
        $onTimeShippingRate = 98.5; // This would come from order delivery data
        
        // Calculate customer satisfaction (based on ratings)
        $customerSatisfaction = $totalReviews > 0 
            ? (($ratingDistribution[5] + $ratingDistribution[4]) / $totalReviews) * 100 
            : 0;

        return Inertia::render('vendor/reviews/VendorRatings', [
            'overallRating' => round($overallRating, 1),
            'totalReviews' => $totalReviews,
            'productReviewsCount' => $productReviewsCount,
            'onTimeShippingRate' => $onTimeShippingRate,
            'customerSatisfaction' => round($customerSatisfaction, 1),
            'ratingDistribution' => $ratingDistribution,
        ]);
    }
}

