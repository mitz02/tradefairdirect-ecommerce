<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SponsoredProduct;
use App\Models\VendorProduct;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminSponsoredProductController extends Controller
{
    /**
     * Display a listing of sponsored products
     */
    public function index(Request $request): Response
    {
        $admin = auth('admin')->user();
        
        if (!in_array($admin->role, ['super_admin', 'admin'])) {
            abort(403, 'Only super admin and admin can manage sponsored products.');
        }

        $query = SponsoredProduct::with(['product.vendor', 'createdBy']);

        // Search
        if ($request->has('search') && $request->search) {
            $query->whereHas('product', function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%');
            });
        }

        // Filter by active status
        if ($request->has('is_active') && $request->is_active !== '') {
            $query->where('is_active', $request->is_active);
        }

        $sponsoredProducts = $query->latest()->paginate(15);

        return Inertia::render('admin/sponsored-products/Index', [
            'sponsoredProducts' => $sponsoredProducts,
            'filters' => $request->only(['search', 'is_active']),
        ]);
    }

    /**
     * Show the form for creating a new sponsored product
     */
    public function create(): Response
    {
        $admin = auth('admin')->user();
        
        if (!in_array($admin->role, ['super_admin', 'admin'])) {
            abort(403, 'Only super admin and admin can create sponsored products.');
        }

        // Get approved and active products
        $products = VendorProduct::where('approval_status', 'approved')
            ->whereIn('status', ['active', 'published'])
            ->whereHas('vendor')
            ->with(['vendor'])
            ->latest()
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'price' => $product->price,
                    'sale_price' => $product->sale_price,
                    'image' => $product->images && count($product->images) > 0 
                        ? (is_string($product->images[0]) ? asset('storage/' . $product->images[0]) : asset('storage/' . $product->images[0]['url']))
                        : '/placeholder-product.jpg',
                    'vendor' => [
                        'store_name' => $product->vendor->store_name ?? 'N/A',
                    ],
                ];
            });

        return Inertia::render('admin/sponsored-products/Create', [
            'products' => $products,
        ]);
    }

    /**
     * Store a newly created sponsored product
     */
    public function store(Request $request)
    {
        $admin = auth('admin')->user();
        
        if (!in_array($admin->role, ['super_admin', 'admin'])) {
            abort(403, 'Only super admin and admin can create sponsored products.');
        }

        $validated = $request->validate([
            'product_id' => 'required|exists:vendor_products,id',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after:start_date',
            'position' => 'required|integer|min:1|max:10',
            'is_active' => 'boolean',
        ]);

        // Check if product is already sponsored in the date range
        $existing = SponsoredProduct::where('product_id', $validated['product_id'])
            ->where(function ($q) use ($validated) {
                $q->whereBetween('start_date', [$validated['start_date'], $validated['end_date']])
                  ->orWhereBetween('end_date', [$validated['start_date'], $validated['end_date']])
                  ->orWhere(function ($q) use ($validated) {
                      $q->where('start_date', '<=', $validated['start_date'])
                        ->where('end_date', '>=', $validated['end_date']);
                  });
            })
            ->where('is_active', true)
            ->first();

        if ($existing) {
            return back()->withErrors([
                'product_id' => 'This product is already sponsored during the selected date range.'
            ]);
        }

        SponsoredProduct::create([
            'product_id' => $validated['product_id'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'position' => $validated['position'],
            'is_active' => $validated['is_active'] ?? true,
            'created_by' => $admin->id,
        ]);

        return redirect()->route('admin.sponsored-products.index')
            ->with('success', 'Sponsored product created successfully.');
    }

    /**
     * Display the specified sponsored product
     */
    public function show(SponsoredProduct $sponsoredProduct): Response
    {
        $admin = auth('admin')->user();
        
        if (!in_array($admin->role, ['super_admin', 'admin'])) {
            abort(403, 'Only super admin and admin can view sponsored products.');
        }

        $sponsoredProduct->load(['product.vendor', 'createdBy']);

        return Inertia::render('admin/sponsored-products/Show', [
            'sponsoredProduct' => $sponsoredProduct,
        ]);
    }

    /**
     * Show the form for editing the specified sponsored product
     */
    public function edit(SponsoredProduct $sponsoredProduct): Response
    {
        $admin = auth('admin')->user();
        
        if (!in_array($admin->role, ['super_admin', 'admin'])) {
            abort(403, 'Only super admin and admin can edit sponsored products.');
        }

        // Get all approved and active products
        $products = VendorProduct::where('approval_status', 'approved')
            ->whereIn('status', ['active', 'published'])
            ->whereHas('vendor')
            ->with(['vendor'])
            ->latest()
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'price' => $product->price,
                    'sale_price' => $product->sale_price,
                    'image' => $product->images && count($product->images) > 0 
                        ? (is_string($product->images[0]) ? asset('storage/' . $product->images[0]) : asset('storage/' . $product->images[0]['url']))
                        : '/placeholder-product.jpg',
                    'vendor' => [
                        'store_name' => $product->vendor->store_name ?? 'N/A',
                    ],
                ];
            });

        return Inertia::render('admin/sponsored-products/Edit', [
            'sponsoredProduct' => $sponsoredProduct,
            'products' => $products,
        ]);
    }

    /**
     * Update the specified sponsored product
     */
    public function update(Request $request, SponsoredProduct $sponsoredProduct)
    {
        $admin = auth('admin')->user();
        
        if (!in_array($admin->role, ['super_admin', 'admin'])) {
            abort(403, 'Only super admin and admin can update sponsored products.');
        }

        $validated = $request->validate([
            'product_id' => 'required|exists:vendor_products,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'position' => 'required|integer|min:1|max:10',
            'is_active' => 'boolean',
        ]);

        // Check if product is already sponsored in the date range (excluding current)
        $existing = SponsoredProduct::where('product_id', $validated['product_id'])
            ->where('id', '!=', $sponsoredProduct->id)
            ->where(function ($q) use ($validated) {
                $q->whereBetween('start_date', [$validated['start_date'], $validated['end_date']])
                  ->orWhereBetween('end_date', [$validated['start_date'], $validated['end_date']])
                  ->orWhere(function ($q) use ($validated) {
                      $q->where('start_date', '<=', $validated['start_date'])
                        ->where('end_date', '>=', $validated['end_date']);
                  });
            })
            ->where('is_active', true)
            ->first();

        if ($existing) {
            return back()->withErrors([
                'product_id' => 'This product is already sponsored during the selected date range.'
            ]);
        }

        $sponsoredProduct->update([
            'product_id' => $validated['product_id'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'position' => $validated['position'],
            'is_active' => $validated['is_active'] ?? $sponsoredProduct->is_active,
        ]);

        return redirect()->route('admin.sponsored-products.index')
            ->with('success', 'Sponsored product updated successfully.');
    }

    /**
     * Remove the specified sponsored product
     */
    public function destroy(SponsoredProduct $sponsoredProduct)
    {
        $admin = auth('admin')->user();
        
        if (!in_array($admin->role, ['super_admin', 'admin'])) {
            abort(403, 'Only super admin and admin can delete sponsored products.');
        }

        $sponsoredProduct->delete();

        return redirect()->route('admin.sponsored-products.index')
            ->with('success', 'Sponsored product deleted successfully.');
    }
}

