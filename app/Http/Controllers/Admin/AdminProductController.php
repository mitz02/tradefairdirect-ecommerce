<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VendorProduct;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminProductController extends Controller
{
    public function index(Request $request): Response
    {
        $query = VendorProduct::with(['vendor', 'categories.category', 'variations']);

        // Search
        if ($request->has('search') && $request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('description', 'like', '%' . $request->search . '%')
                  ->orWhere('sku', 'like', '%' . $request->search . '%');
            });
        }

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        // Filter by approval status
        if ($request->has('approval_status') && $request->approval_status) {
            $query->where('approval_status', $request->approval_status);
        }

        // Filter by vendor
        if ($request->has('vendor_id') && $request->vendor_id) {
            $query->where('vendor_id', $request->vendor_id);
        }

        $products = $query->latest()->paginate(15);

        // Get all vendors for the filter dropdown
        $vendors = \App\Models\Vendor::with('user')
            ->where('status', 'active')
            ->orderBy('store_name')
            ->get()
            ->map(function ($vendor) {
                return [
                    'id' => $vendor->id,
                    'store_name' => $vendor->store_name,
                    'user_name' => $vendor->user->name ?? 'N/A',
                ];
            });

        return Inertia::render('admin/products/Index', [
            'products' => $products,
            'vendors' => $vendors,
            'filters' => $request->only(['search', 'status', 'approval_status', 'vendor_id']),
        ]);
    }

    public function show(VendorProduct $product): Response
    {
        $product->load([
            'vendor',
            'categories.category',
            'tags',
            'variations',
            'attributes',
            // Only load reviews if the table exists, otherwise skip
        ]);

        // Try to load reviews, but don't fail if table doesn't exist
        try {
            $product->load('reviews.buyer');
        } catch (\Exception $e) {
            // Table doesn't exist yet, skip reviews
        }

        return Inertia::render('admin/products/Show', [
            'product' => $product,
        ]);
    }

    public function approve(VendorProduct $product)
    {
        $admin = auth('admin')->user();
        
        $product->update([
            'approval_status' => 'approved',
            'approved_by' => $admin->id,
            'approved_at' => now(),
            'rejection_reason' => null,
            // Set status to 'active' if it was 'pending', otherwise keep current status
            'status' => $product->status === 'pending' ? 'active' : $product->status,
        ]);

        return back()->with('success', 'Product approved successfully.');
    }

    public function reject(VendorProduct $product, Request $request)
    {
        $admin = auth('admin')->user();
        
        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $product->update([
            'approval_status' => 'rejected',
            'rejection_reason' => $validated['reason'] ?? null,
            'approved_by' => null,
            'approved_at' => null,
        ]);

        return back()->with('success', 'Product rejected.');
    }

    public function toggleFeatured(VendorProduct $product)
    {
        $product->update([
            'featured' => !$product->featured,
        ]);

        $status = $product->featured ? 'marked as featured' : 'unmarked as featured';
        return back()->with('success', "Product {$status} successfully.");
    }

    public function toggleTopProduct(VendorProduct $product)
    {
        $product->update([
            'is_top_product' => !$product->is_top_product,
        ]);

        $status = $product->is_top_product ? 'marked as top product' : 'unmarked as top product';
        return back()->with('success', "Product {$status} successfully.");
    }
}
