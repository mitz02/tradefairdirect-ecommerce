<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerCompare;
use Illuminate\Http\Request;

class BuyerCompareController extends Controller
{
    /**
     * Toggle compare status
     */
    public function toggle(Request $request)
    {
        $buyer = auth()->user();

        $validated = $request->validate([
            'product_id' => 'required|exists:vendor_products,id',
        ]);

        // Limit to 4 products max
        $compareCount = BuyerCompare::where('buyer_id', $buyer->id)->count();
        
        $compare = BuyerCompare::where('buyer_id', $buyer->id)
            ->where('product_id', $validated['product_id'])
            ->first();

        if ($compare) {
            $compare->delete();
            $inCompare = false;
        } else {
            if ($compareCount >= 4) {
                $compareIds = $buyer->buyerCompares()->pluck('product_id')->toArray();
                if (request()->expectsJson() || request()->wantsJson()) {
                    return response()->json([
                        'message' => 'You can compare up to 4 products at a time.',
                        'in_compare' => false,
                        'compare_ids' => $compareIds,
                    ], 400);
                }
                return back()->withErrors(['compare' => 'You can compare up to 4 products at a time.']);
            }
            
            BuyerCompare::create([
                'buyer_id' => $buyer->id,
                'product_id' => $validated['product_id'],
            ]);
            $inCompare = true;
        }

        // Get updated compare IDs
        $compareIds = $buyer->buyerCompares()->pluck('product_id')->toArray();

        if (request()->expectsJson() || request()->wantsJson()) {
            return response()->json([
                'message' => $inCompare ? 'Added to compare' : 'Removed from compare',
                'in_compare' => $inCompare,
                'compare_ids' => $compareIds,
            ]);
        }

        return back()->with([
            'success' => $inCompare ? 'Added to compare.' : 'Removed from compare.',
            'compare_ids' => $compareIds,
        ]);
    }

    /**
     * Get user's compare list
     */
    public function index()
    {
        $buyer = auth()->user();
        
        $compares = $buyer->buyerCompares()
            ->with([
                'product.vendor.user',
                'product.categories.category',
                'product.variations' => function ($query) {
                    $query->where('status', 'active');
                },
                'product.attributes' => function ($query) {
                    $query->where('used_for_variations', true);
                }
            ])
            ->latest()
            ->get()
            ->map(function ($compare) {
                return [
                    'id' => $compare->id,
                    'product' => [
                        'id' => $compare->product->id,
                        'name' => $compare->product->name,
                        'slug' => $compare->product->slug,
                        'description' => $compare->product->description,
                        'short_description' => $compare->product->short_description,
                        'price' => $compare->product->price,
                        'sale_price' => $compare->product->sale_price,
                        'stock_quantity' => $compare->product->stock_quantity,
                        'sku' => $compare->product->sku,
                        'images' => $compare->product->images ?? [],
                        'type' => $compare->product->type,
                        'vendor' => [
                            'id' => $compare->product->vendor->id ?? null,
                            'store_name' => $compare->product->vendor->store_name ?? 'N/A',
                        ],
                        'categories' => $compare->product->categories->map(function ($cat) {
                            return [
                                'id' => $cat->category->id ?? null,
                                'name' => $cat->category->name ?? 'N/A',
                            ];
                        }),
                        'variations' => $compare->product->variations->map(function ($variation) {
                            return [
                                'id' => $variation->id,
                                'price' => $variation->price,
                                'sale_price' => $variation->sale_price,
                                'stock_quantity' => $variation->stock_quantity,
                                'sku' => $variation->sku,
                                'attributes' => $variation->attributes ?? [],
                            ];
                        }),
                        'attributes' => $compare->product->attributes->map(function ($attr) {
                            return [
                                'id' => $attr->id,
                                'name' => $attr->name,
                                'type' => $attr->type,
                                'options' => $attr->options ?? [],
                            ];
                        }),
                    ],
                    'created_at' => $compare->created_at,
                ];
            });

        return \Inertia\Inertia::render('buyer/compare/Index', [
            'compares' => $compares,
        ]);
    }

    /**
     * Remove a product from compare
     */
    public function destroy($id)
    {
        $buyer = auth()->user();
        
        $compare = BuyerCompare::where('buyer_id', $buyer->id)
            ->findOrFail($id);
        
        $compare->delete();

        return back()->with('success', 'Product removed from compare list.');
    }
}
