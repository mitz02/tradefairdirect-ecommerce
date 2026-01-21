<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorProductReview;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class ReviewAnalyticsController extends Controller
{
    public function index(): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        // Get review trends for last 6 months
        $reviewTrendData = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $startOfMonth = $date->copy()->startOfMonth();
            $endOfMonth = $date->copy()->endOfMonth();
            
            $reviews = VendorProductReview::whereHas('product', function ($query) use ($vendor) {
                $query->where('vendor_id', $vendor->id);
            })
                ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                ->get();
            
            $reviewTrendData[] = [
                'month' => $date->format('M'),
                'reviews' => $reviews->count(),
                'avgRating' => $reviews->count() > 0 ? round($reviews->avg('rating'), 1) : 0,
            ];
        }

        // Get top rated products
        $topRatedProducts = $vendor->products()
            ->withCount(['reviews' => function ($query) {
                $query->where('is_approved', true);
            }])
            ->get()
            ->map(function ($product) {
                $approvedReviews = $product->reviews()->where('is_approved', true)->get();
                $avgRating = $approvedReviews->count() > 0 ? $approvedReviews->avg('rating') : 0;
                
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'rating' => round($avgRating, 1),
                    'reviews' => $approvedReviews->count(),
                ];
            })
            ->filter(function ($product) {
                return $product['reviews'] > 0;
            })
            ->sortByDesc('rating')
            ->take(5)
            ->values();

        // Get low rated products
        $lowRatedProducts = $vendor->products()
            ->withCount(['reviews' => function ($query) {
                $query->where('is_approved', true);
            }])
            ->get()
            ->map(function ($product) {
                $approvedReviews = $product->reviews()->where('is_approved', true)->get();
                $avgRating = $approvedReviews->count() > 0 ? $approvedReviews->avg('rating') : 0;
                
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'rating' => round($avgRating, 1),
                    'reviews' => $approvedReviews->count(),
                ];
            })
            ->filter(function ($product) {
                return $product['reviews'] > 0;
            })
            ->sortBy('rating')
            ->take(5)
            ->values();

        return Inertia::render('vendor/reviews/ReviewAnalytics', [
            'reviewTrendData' => $reviewTrendData,
            'topRatedProducts' => $topRatedProducts,
            'lowRatedProducts' => $lowRatedProducts,
        ]);
    }
}

