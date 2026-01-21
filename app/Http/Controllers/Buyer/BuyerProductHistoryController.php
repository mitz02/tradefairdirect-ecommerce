<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerProductHistory;
use App\Models\VendorProduct;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\DB;

class BuyerProductHistoryController extends Controller
{
    /**
     * Track a product view
     */
    public function track(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:vendor_products,id',
        ]);

        if (!auth()->check()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized']);
        }

        $buyer = auth()->user();
        $productId = $request->product_id;

        // Check if already viewed today
        $today = now()->startOfDay();
        $exists = BuyerProductHistory::where('buyer_id', $buyer->id)
            ->where('product_id', $productId)
            ->where('viewed_at', '>=', $today)
            ->exists();

        if (!$exists) {
            BuyerProductHistory::create([
                'buyer_id' => $buyer->id,
                'product_id' => $productId,
                'viewed_at' => now(),
            ]);
        } else {
            // Update viewed_at to current time
            BuyerProductHistory::where('buyer_id', $buyer->id)
                ->where('product_id', $productId)
                ->where('viewed_at', '>=', $today)
                ->update(['viewed_at' => now()]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Get today's browsing history
     */
    public function today(Request $request)
    {
        if (!auth()->check()) {
            return response()->json(['products' => []]);
        }

        $buyer = auth()->user();
        $today = now()->startOfDay();

        $histories = BuyerProductHistory::where('buyer_id', $buyer->id)
            ->where('viewed_at', '>=', $today)
            ->with(['product' => function ($query) {
                $query->visibleToBuyers()
                    ->with(['vendor']);
            }])
            ->orderBy('viewed_at', 'desc')
            ->limit(20)
            ->get()
            ->filter(function ($history) {
                return $history->product !== null;
            })
            ->map(function ($history) {
                $product = $history->product;
                $images = is_array($product->images) ? $product->images : [];
                $firstImage = !empty($images) ? (is_array($images[0]) ? $images[0]['url'] ?? $images[0] : $images[0]) : '/placeholder-product.jpg';
                
                if ($firstImage && !str_starts_with($firstImage, 'http') && !str_starts_with($firstImage, '/storage/')) {
                    $firstImage = '/storage/' . $firstImage;
                }

                $priceData = $this->getProductPriceData($product);

                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'price' => $product->price,
                    'sale_price' => $product->sale_price,
                    'price_data' => $priceData,
                    'type' => $product->type,
                    'image' => $firstImage,
                    'vendor' => [
                        'store_name' => $product->vendor->store_name ?? 'N/A',
                    ],
                    'viewed_at' => $history->viewed_at->toISOString(),
                ];
            })
            ->values();

        return response()->json(['products' => $histories]);
    }

    /**
     * Get all browsing history (for dashboard)
     */
    public function index(Request $request): Response
    {
        $buyer = auth()->user();
        $today = now()->startOfDay();

        $histories = BuyerProductHistory::where('buyer_id', $buyer->id)
            ->where('viewed_at', '>=', $today)
            ->with(['product' => function ($query) {
                $query->visibleToBuyers()
                    ->with(['vendor']);
            }])
            ->orderBy('viewed_at', 'desc')
            ->paginate(24);

        $products = $histories->getCollection()
            ->filter(function ($history) {
                return $history->product !== null;
            })
            ->map(function ($history) {
                $product = $history->product;
                $images = is_array($product->images) ? $product->images : [];
                $firstImage = !empty($images) ? (is_array($images[0]) ? $images[0]['url'] ?? $images[0] : $images[0]) : '/placeholder-product.jpg';
                
                if ($firstImage && !str_starts_with($firstImage, 'http') && !str_starts_with($firstImage, '/storage/')) {
                    $firstImage = '/storage/' . $firstImage;
                }

                $priceData = $this->getProductPriceData($product);

                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'price' => $product->price,
                    'sale_price' => $product->sale_price,
                    'price_data' => $priceData,
                    'image' => $firstImage,
                    'vendor' => [
                        'id' => $product->vendor->id ?? null,
                        'store_name' => $product->vendor->store_name ?? 'N/A',
                    ],
                    'viewed_at' => $history->viewed_at->toISOString(),
                    'stock_quantity' => $product->stock_quantity,
                    'manage_stock' => $product->manage_stock,
                ];
            })
            ->values();

        return Inertia::render('buyer/history/Index', [
            'products' => [
                'data' => $products,
                'links' => $histories->linkCollection(),
                'meta' => [
                    'current_page' => $histories->currentPage(),
                    'last_page' => $histories->lastPage(),
                    'per_page' => $histories->perPage(),
                    'total' => $histories->total(),
                    'from' => $histories->firstItem(),
                    'to' => $histories->lastItem(),
                ],
            ],
        ]);
    }

    /**
     * Get product price data
     */
    private function getProductPriceData($product)
    {
        if ($product->type === 'variable' && $product->variations && $product->variations->count() > 0) {
            $salePrices = $product->variations->map(function ($variation) {
                return $variation->sale_price ?? $variation->price;
            })->filter()->sort()->values();
            
            $originalPrices = $product->variations->map(function ($variation) {
                return $variation->price;
            })->filter()->sort()->values();
            
            if ($salePrices->count() > 0) {
                $minPrice = $salePrices->first();
                $maxPrice = $salePrices->last();
                $minOriginalPrice = $originalPrices->first();
                $maxOriginalPrice = $originalPrices->last();
                
                if ($minPrice == $maxPrice) {
                    return [
                        'display' => 'single',
                        'min' => $minPrice,
                        'max' => $maxPrice,
                        'original_min' => $minOriginalPrice,
                        'original_max' => $maxOriginalPrice,
                    ];
                }
                
                return [
                    'display' => 'range',
                    'min' => $minPrice,
                    'max' => $maxPrice,
                    'original_min' => $minOriginalPrice,
                    'original_max' => $maxOriginalPrice,
                ];
            }
        }
        
        return [
            'display' => 'single',
            'min' => $product->sale_price ?? $product->price,
            'max' => $product->sale_price ?? $product->price,
            'original_min' => $product->price,
            'original_max' => $product->price,
        ];
    }
}
