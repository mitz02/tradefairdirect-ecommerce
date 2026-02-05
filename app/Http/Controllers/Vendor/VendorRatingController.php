<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerOrder;
use App\Models\VendorBuyerRating;
use App\Models\VendorOrderItemReview;
use Illuminate\Http\Request;

class VendorRatingController extends Controller
{
    /**
     * Rate the buyer for a completed order
     */
    public function rateBuyer(Request $request)
    {
        $user = auth()->user();
        $vendor = $user->vendor;

        if (!$vendor) {
            return back()->withErrors(['vendor' => 'Vendor profile not found.']);
        }

        $validated = $request->validate([
            'order_id' => 'required|exists:buyer_orders,id',
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:2000',
        ]);

        $order = BuyerOrder::where('id', $validated['order_id'])
            ->where('vendor_id', $vendor->id)
            ->where('status', 'completed')
            ->firstOrFail();

        $existing = VendorBuyerRating::where('vendor_id', $vendor->id)
            ->where('order_id', $order->id)
            ->first();

        if ($existing) {
            $existing->update([
                'rating' => $validated['rating'],
                'review' => $validated['review'] ?? null,
            ]);
            return back()->with('success', 'Buyer rating updated successfully.');
        }

        VendorBuyerRating::create([
            'vendor_id' => $vendor->id,
            'buyer_id' => $order->buyer_id,
            'order_id' => $order->id,
            'rating' => $validated['rating'],
            'review' => $validated['review'] ?? null,
        ]);

        return back()->with('success', 'Buyer rated successfully.');
    }

    /**
     * Rate a product (order item) for a completed order
     */
    public function rateProduct(Request $request)
    {
        $user = auth()->user();
        $vendor = $user->vendor;

        if (!$vendor) {
            return back()->withErrors(['vendor' => 'Vendor profile not found.']);
        }

        $validated = $request->validate([
            'order_id' => 'required|exists:buyer_orders,id',
            'order_item_id' => 'required|exists:buyer_order_items,id',
            'product_id' => 'required|exists:vendor_products,id',
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:2000',
        ]);

        $order = BuyerOrder::where('id', $validated['order_id'])
            ->where('vendor_id', $vendor->id)
            ->where('status', 'completed')
            ->firstOrFail();

        // Verify order item belongs to this order and product
        $orderItem = $order->items()->where('id', $validated['order_item_id'])
            ->where('product_id', $validated['product_id'])
            ->firstOrFail();

        $existing = VendorOrderItemReview::where('vendor_id', $vendor->id)
            ->where('order_item_id', $orderItem->id)
            ->first();

        if ($existing) {
            $existing->update([
                'rating' => $validated['rating'],
                'review' => $validated['review'] ?? null,
            ]);
            return back()->with('success', 'Product rating updated successfully.');
        }

        VendorOrderItemReview::create([
            'vendor_id' => $vendor->id,
            'order_id' => $order->id,
            'order_item_id' => $orderItem->id,
            'product_id' => $validated['product_id'],
            'rating' => $validated['rating'],
            'review' => $validated['review'] ?? null,
        ]);

        return back()->with('success', 'Product rated successfully.');
    }
}
