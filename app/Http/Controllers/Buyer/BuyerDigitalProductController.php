<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\VendorProduct;
use App\Models\Buyer\BuyerOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BuyerDigitalProductController extends Controller
{
    /**
     * Download digital product
     */
    public function download(Request $request, $productId)
    {
        $buyer = auth()->user();
        
        $product = VendorProduct::findOrFail($productId);
        
        if (!$product->is_digital || !$product->digital_file_path) {
            abort(404, 'Digital product file not found.');
        }

        // Check if buyer has purchased this product
        $hasPurchased = BuyerOrder::where('buyer_id', $buyer->id)
            ->whereHas('items', function ($query) use ($productId) {
                $query->where('product_id', $productId);
            })
            ->where('payment_status', 'paid')
            ->exists();

        if (!$hasPurchased) {
            abort(403, 'You must purchase this product before downloading.');
        }

        // Check download limit
        if ($product->download_limit && $product->download_count >= $product->download_limit) {
            abort(403, 'Download limit reached for this product.');
        }

        // Increment download count
        $product->increment('download_count');

        // Return file download
        if (Storage::disk('private')->exists($product->digital_file_path)) {
            return Storage::disk('private')->download(
                $product->digital_file_path,
                $product->digital_file_name
            );
        }

        abort(404, 'File not found.');
    }
}
