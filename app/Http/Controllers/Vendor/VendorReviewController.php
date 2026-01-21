<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorProductReview;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VendorReviewController extends Controller
{
    public function index(): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        $reviews = VendorProductReview::whereHas('product', function ($query) use ($vendor) {
            $query->where('vendor_id', $vendor->id);
        })
            ->with(['product', 'buyer'])
            ->latest()
            ->paginate(15);

        $products = $vendor->products()
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        return Inertia::render('vendor/reviews/ProductReviews', [
            'reviews' => $reviews,
            'products' => $products,
        ]);
    }

    public function respond(Request $request, VendorProductReview $vendorProductReview)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        // Check if the review belongs to a product owned by this vendor
        if (!$vendor || !$vendorProductReview->product || $vendorProductReview->product->vendor_id !== $vendor->id) {
            abort(403);
        }

        $validated = $request->validate([
            'response' => 'required|string|max:1000',
        ]);

        // Note: response and responded_at fields are not in the migration
        // If you need vendor responses to reviews, add these fields to the migration
        // For now, we'll just acknowledge the action
        // $vendorProductReview->update([
        //     'response' => $validated['response'],
        //     'responded_at' => now(),
        // ]);

        return back()->with('success', 'Response functionality will be available after adding response fields to reviews table.');
    }

    public function approve(VendorProductReview $vendorProductReview)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor || !$vendorProductReview->product || $vendorProductReview->product->vendor_id !== $vendor->id) {
            abort(403);
        }

        $vendorProductReview->update([
            'is_approved' => true,
        ]);

        return back()->with('success', 'Review approved successfully.');
    }

    public function hide(VendorProductReview $vendorProductReview)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor || !$vendorProductReview->product || $vendorProductReview->product->vendor_id !== $vendor->id) {
            abort(403);
        }

        $vendorProductReview->update([
            'is_approved' => false,
        ]);

        return back()->with('success', 'Review hidden successfully.');
    }
}

