<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\VendorProductReview;
use App\Models\VendorProduct;
use App\Models\Buyer\BuyerOrder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BuyerProductReviewController extends Controller
{
    /**
     * Store a new product review
     */
    public function store(Request $request)
    {
        $buyer = auth()->user();

        $validated = $request->validate([
            'product_id' => 'required|exists:vendor_products,id',
            'order_id' => 'nullable|exists:buyer_orders,id',
            'rating' => 'required|integer|min:1|max:5',
            'title' => 'nullable|string|max:255',
            'comment' => 'nullable|string|max:2000',
            'images' => 'nullable|array',
            'images.*' => 'file|image|max:5120', // 5MB max
        ]);

        // Verify product exists and allows reviews
        $product = VendorProduct::findOrFail($validated['product_id']);
        
        if (!$product->allow_reviews) {
            return back()->withErrors(['product' => 'This product does not allow reviews.']);
        }

        // Check if buyer already reviewed this product
        $existingReview = VendorProductReview::where('product_id', $validated['product_id'])
            ->where('buyer_id', $buyer->id)
            ->first();

        if ($existingReview) {
            return back()->withErrors(['product' => 'You have already reviewed this product.']);
        }

        // If order_id is provided, verify it belongs to buyer and contains this product
        $isVerifiedPurchase = false;
        if (isset($validated['order_id'])) {
            $order = BuyerOrder::where('id', $validated['order_id'])
                ->where('buyer_id', $buyer->id)
                ->where('vendor_id', $product->vendor_id)
                ->first();

            if ($order) {
                // Check if order contains this product
                $orderItem = $order->items()->where('product_id', $validated['product_id'])->first();
                if ($orderItem) {
                    $isVerifiedPurchase = true;
                }
            }
        }

        // Handle image uploads
        $imageUrls = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $path = $file->store('product_reviews', 'public');
                $imageUrls[] = '/storage/' . $path;
            }
        }

        VendorProductReview::create([
            'product_id' => $validated['product_id'],
            'buyer_id' => $buyer->id,
            'order_id' => $validated['order_id'] ?? null,
            'rating' => $validated['rating'],
            'title' => $validated['title'] ?? null,
            'comment' => $validated['comment'] ?? null,
            'images' => $imageUrls,
            'is_approved' => false, // Requires vendor approval
            'is_verified_purchase' => $isVerifiedPurchase,
        ]);

        return back()->with('success', 'Product review submitted successfully. It will be visible after vendor approval.');
    }

    /**
     * Update a product review
     */
    public function update(Request $request, VendorProductReview $vendorProductReview)
    {
        $buyer = auth()->user();

        if ($vendorProductReview->buyer_id !== $buyer->id) {
            abort(403);
        }

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'title' => 'nullable|string|max:255',
            'comment' => 'nullable|string|max:2000',
            'images' => 'nullable|array',
            'images.*' => 'file|image|max:5120',
        ]);

        // Handle new image uploads
        $imageUrls = $vendorProductReview->images ?? [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $path = $file->store('product_reviews', 'public');
                $imageUrls[] = '/storage/' . $path;
            }
        }

        $vendorProductReview->update([
            'rating' => $validated['rating'],
            'title' => $validated['title'] ?? null,
            'comment' => $validated['comment'] ?? null,
            'images' => $imageUrls,
            'is_approved' => false, // Reset approval status after update
        ]);

        return back()->with('success', 'Product review updated successfully.');
    }

    /**
     * Delete a product review
     */
    public function destroy(VendorProductReview $vendorProductReview)
    {
        $buyer = auth()->user();

        if ($vendorProductReview->buyer_id !== $buyer->id) {
            abort(403);
        }

        $vendorProductReview->delete();

        return back()->with('success', 'Product review deleted successfully.');
    }
}

