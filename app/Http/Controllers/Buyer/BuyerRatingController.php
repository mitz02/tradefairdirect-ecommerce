<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerRating;
use App\Models\Buyer\BuyerOrder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BuyerRatingController extends Controller
{
    /**
     * Display a listing of buyer ratings
     */
    public function index(): Response
    {
        $buyer = auth()->user();
        
        $ratings = $buyer->buyerRatings()
            ->with(['order', 'vendor.user', 'logisticsProvider'])
            ->latest()
            ->paginate(15);

        return Inertia::render('buyer/ratings/Index', [
            'ratings' => $ratings,
        ]);
    }

    /**
     * Store a newly created rating
     */
    public function store(Request $request)
    {
        $buyer = auth()->user();

        $validated = $request->validate([
            'order_id' => 'required|exists:buyer_orders,id',
            'vendor_id' => 'nullable|exists:vendors,id',
            'logistics_provider_id' => 'nullable|exists:users,id',
            'rating_type' => 'required|in:vendor,logistics,product',
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:2000',
            'media' => 'nullable|array',
            'media.*' => 'file|image|max:5120',
        ]);

        // Verify order belongs to buyer and is delivered
        $order = BuyerOrder::where('id', $validated['order_id'])
            ->where('buyer_id', $buyer->id)
            ->whereIn('status', ['delivered', 'completed'])
            ->firstOrFail();

        // Handle media uploads
        $mediaUrls = [];
        if ($request->hasFile('media')) {
            foreach ($request->file('media') as $file) {
                $path = $file->store('buyer_ratings', 'public');
                $mediaUrls[] = '/storage/' . $path;
            }
        }

        BuyerRating::create([
            'buyer_id' => $buyer->id,
            'order_id' => $order->id,
            'vendor_id' => $validated['vendor_id'] ?? $order->vendor_id,
            'logistics_provider_id' => $validated['logistics_provider_id'] ?? $order->logistics_provider_id,
            'rating_type' => $validated['rating_type'],
            'rating' => $validated['rating'],
            'review' => $validated['review'] ?? null,
            'media' => $mediaUrls,
            'is_verified_purchase' => true,
            'is_visible' => true,
        ]);

        return back()->with('success', 'Rating submitted successfully.');
    }

    /**
     * Update the specified rating
     */
    public function update(Request $request, $rating)
    {
        $buyer = auth()->user();
        $buyerRating = BuyerRating::findOrFail($rating);

        if ($buyerRating->buyer_id !== $buyer->id) {
            abort(403);
        }

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:2000',
            'media' => 'nullable|array',
            'media.*' => 'file|image|max:5120',
        ]);

        // Handle new media uploads
        $mediaUrls = $buyerRating->media ?? [];
        if ($request->hasFile('media')) {
            foreach ($request->file('media') as $file) {
                $path = $file->store('buyer_ratings', 'public');
                $mediaUrls[] = '/storage/' . $path;
            }
        }

        $buyerRating->update([
            'rating' => $validated['rating'],
            'review' => $validated['review'] ?? null,
            'media' => $mediaUrls,
        ]);

        return back()->with('success', 'Rating updated successfully.');
    }

    /**
     * Remove the specified rating
     */
    public function destroy($rating)
    {
        $buyer = auth()->user();
        $buyerRating = BuyerRating::findOrFail($rating);

        if ($buyerRating->buyer_id !== $buyer->id) {
            abort(403);
        }

        $buyerRating->delete();

        return back()->with('success', 'Rating deleted successfully.');
    }
}
