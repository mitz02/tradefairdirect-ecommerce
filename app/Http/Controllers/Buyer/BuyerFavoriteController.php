<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerFavorite;
use Illuminate\Http\Request;

class BuyerFavoriteController extends Controller
{
    /**
     * Toggle favorite status
     */
    public function toggle(Request $request)
    {
        $buyer = auth()->user();

        $validated = $request->validate([
            'product_id' => 'required|exists:vendor_products,id',
        ]);

        $favorite = BuyerFavorite::where('buyer_id', $buyer->id)
            ->where('product_id', $validated['product_id'])
            ->first();

        if ($favorite) {
            $favorite->delete();
            $isFavorite = false;
        } else {
            BuyerFavorite::create([
                'buyer_id' => $buyer->id,
                'product_id' => $validated['product_id'],
            ]);
            $isFavorite = true;
        }

        // Get updated favorite IDs and count
        $favoriteIds = $buyer->buyerFavorites()->pluck('product_id')->toArray();
        $favoriteCount = count($favoriteIds);

        if (request()->expectsJson() || request()->wantsJson()) {
            return response()->json([
                'message' => $isFavorite ? 'Added to favorites' : 'Removed from favorites',
                'is_favorite' => $isFavorite,
                'favorite_ids' => $favoriteIds,
                'favorite_count' => $favoriteCount,
            ]);
        }

        return back()->with([
            'success' => $isFavorite ? 'Added to favorites.' : 'Removed from favorites.',
            'favorite_ids' => $favoriteIds,
            'favorite_count' => $favoriteCount,
        ]);
    }

    /**
     * Get user's favorites
     */
    public function index()
    {
        $buyer = auth()->user();
        
        $favorites = $buyer->buyerFavorites()
            ->with([
                'product.vendor.user',
                'product.categories.category',
                'product.variations' => function ($query) {
                    $query->where('status', 'active');
                }
            ])
            ->latest()
            ->paginate(20)
            ->through(function ($favorite) {
                return [
                    'id' => $favorite->id,
                    'product' => [
                        'id' => $favorite->product->id,
                        'name' => $favorite->product->name,
                        'slug' => $favorite->product->slug,
                        'price' => $favorite->product->price,
                        'sale_price' => $favorite->product->sale_price,
                        'stock_quantity' => $favorite->product->stock_quantity,
                        'images' => $favorite->product->images ?? [],
                        'vendor' => [
                            'id' => $favorite->product->vendor->id ?? null,
                            'store_name' => $favorite->product->vendor->store_name ?? 'N/A',
                        ],
                        'categories' => $favorite->product->categories->map(function ($cat) {
                            return [
                                'id' => $cat->category->id ?? null,
                                'name' => $cat->category->name ?? 'N/A',
                            ];
                        }),
                    ],
                    'created_at' => $favorite->created_at,
                ];
            });

        return \Inertia\Inertia::render('buyer/favorites/Index', [
            'favorites' => $favorites,
        ]);
    }

    /**
     * Remove a favorite
     */
    public function destroy($id)
    {
        $buyer = auth()->user();
        
        $favorite = BuyerFavorite::where('buyer_id', $buyer->id)
            ->findOrFail($id);
        
        $favorite->delete();

        return back()->with('success', 'Product removed from favorites.');
    }
}
