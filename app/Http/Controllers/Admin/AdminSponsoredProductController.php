<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminSetting;
use App\Models\SponsoredProduct;
use App\Models\VendorProduct;
use Carbon\Carbon;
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

        $query = SponsoredProduct::with(['product.vendor', 'vendor', 'createdBy']);

        // Search
        if ($request->filled('search')) {
            $query->whereHas('product', function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%');
            });
        }

        // Filter by approval status (for vendor-paid: pending, approved, rejected)
        if ($request->filled('approval_status')) {
            if ($request->approval_status === 'vendor_paid') {
                $query->whereNotNull('vendor_id');
            } elseif (in_array($request->approval_status, ['pending', 'approved', 'rejected'])) {
                $query->where('approval_status', $request->approval_status);
            }
        }

        // Filter by active status
        if ($request->has('is_active') && $request->is_active !== '') {
            $query->where('is_active', $request->is_active);
        }

        $sponsoredProducts = $query->latest()->paginate(15);

        $sponsoredProducts->getCollection()->transform(function ($sp) {
            $product = $sp->product;
            $imageUrl = $product ? $product->getFirstImageUrl() : null;
            if ($imageUrl && !str_starts_with($imageUrl, 'http') && !str_starts_with($imageUrl, '/')) {
                $imageUrl = asset($imageUrl);
            }
            return [
                'id' => $sp->id,
                'product_id' => $sp->product_id,
                'vendor_id' => $sp->vendor_id,
                'start_date' => $sp->start_date?->toISOString(),
                'end_date' => $sp->end_date?->toISOString(),
                'days' => $sp->days,
                'amount_paid' => $sp->amount_paid ? (float) $sp->amount_paid : null,
                'payment_reference' => $sp->payment_reference,
                'position' => $sp->position,
                'is_active' => $sp->is_active,
                'approval_status' => $sp->approval_status,
                'clicks' => (int) ($sp->clicks ?? 0),
                'impressions' => (int) ($sp->impressions ?? 0),
                'product' => $product ? [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'price' => $product->price,
                    'sale_price' => $product->sale_price,
                    'image_url' => $imageUrl ?? '/placeholder-product.jpg',
                    'vendor' => $product->vendor ? ['store_name' => $product->vendor->store_name ?? 'N/A'] : null,
                ] : null,
                'vendor' => $sp->vendor ? ['store_name' => $sp->vendor->store_name ?? 'N/A'] : null,
                'created_by' => $sp->created_by,
            ];
        });

        return Inertia::render('admin/sponsored-products/Index', [
            'sponsoredProducts' => $sponsoredProducts,
            'filters' => $request->only(['search', 'is_active', 'approval_status']),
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

        // Get approved and active products with correct image URLs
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
                    'image' => $product->getFirstImageUrl() ?? '/placeholder-product.jpg',
                    'vendor' => [
                        'store_name' => $product->vendor->store_name ?? 'N/A',
                    ],
                ];
            });

        // Pricing tiers (plans) for duration selection
        $pricing = AdminSetting::getValue('admin_settings_sponsored_product_pricing', ['tiers' => []]);
        $pricingTiers = collect($pricing['tiers'] ?? [])->sortBy('days')->values()->all();

        return Inertia::render('admin/sponsored-products/Create', [
            'products' => $products,
            'pricingTiers' => $pricingTiers,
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
            'days' => 'nullable|integer|min:7|max:365',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'position' => 'required|integer|min:1|max:10',
            'is_active' => 'boolean',
        ]);

        // Use plan (days) to set dates, or use provided start/end
        if (!empty($validated['days'])) {
            $startDate = Carbon::today();
            $endDate = Carbon::today()->addDays((int) $validated['days']);
        } elseif (!empty($validated['start_date']) && !empty($validated['end_date'])) {
            $startDate = Carbon::parse($validated['start_date']);
            $endDate = Carbon::parse($validated['end_date']);
            if ($startDate->isPast() && !$startDate->isToday()) {
                return back()->withErrors(['start_date' => 'Start date must be today or a future date.']);
            }
        } else {
            return back()->withErrors([
                'days' => 'Either select a plan (duration in days) or enter both start and end dates.'
            ]);
        }

        if ($endDate->lte($startDate)) {
            return back()->withErrors(['end_date' => 'End date must be after start date.']);
        }

        // Check if product is already sponsored in the date range
        $existing = SponsoredProduct::where('product_id', $validated['product_id'])
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate, $endDate])
                  ->orWhereBetween('end_date', [$startDate, $endDate])
                  ->orWhere(function ($q2) use ($startDate, $endDate) {
                      $q2->where('start_date', '<=', $startDate)->where('end_date', '>=', $endDate);
                  });
            })
            ->where('is_active', true)
            ->first();

        if ($existing) {
            return back()->withErrors([
                'product_id' => 'This product is already sponsored during the selected date range.'
            ]);
        }

        $days = !empty($validated['days']) ? (int) $validated['days'] : $startDate->diffInDays($endDate);

        SponsoredProduct::create([
            'product_id' => $validated['product_id'],
            'start_date' => $startDate,
            'end_date' => $endDate,
            'days' => $days,
            'position' => $validated['position'],
            'is_active' => $validated['is_active'] ?? true,
            'approval_status' => 'approved',
            'created_by' => $admin->id,
        ]);

        return redirect()->route('admin.sponsored-products.index')
            ->with('success', 'Sponsored product created successfully.');
    }

    /**
     * Display the specified sponsored product (details + performance metrics + correct image)
     */
    public function show(SponsoredProduct $sponsoredProduct): Response
    {
        $admin = auth('admin')->user();
        
        if (!in_array($admin->role, ['super_admin', 'admin'])) {
            abort(403, 'Only super admin and admin can view sponsored products.');
        }

        $sponsoredProduct->load(['product.vendor', 'vendor', 'createdBy']);
        $product = $sponsoredProduct->product;
        $productImageUrl = $product ? $product->getFirstImageUrl() : null;
        if ($productImageUrl && !str_starts_with($productImageUrl, 'http') && !str_starts_with($productImageUrl, '/')) {
            $productImageUrl = asset($productImageUrl);
        }

        $payload = [
            'id' => $sponsoredProduct->id,
            'product_id' => $sponsoredProduct->product_id,
            'vendor_id' => $sponsoredProduct->vendor_id,
            'start_date' => $sponsoredProduct->start_date?->toISOString(),
            'end_date' => $sponsoredProduct->end_date?->toISOString(),
            'days' => $sponsoredProduct->days,
            'amount_paid' => $sponsoredProduct->amount_paid ? (float) $sponsoredProduct->amount_paid : null,
            'payment_reference' => $sponsoredProduct->payment_reference,
            'position' => $sponsoredProduct->position,
            'is_active' => $sponsoredProduct->is_active,
            'approval_status' => $sponsoredProduct->approval_status,
            'clicks' => (int) ($sponsoredProduct->clicks ?? 0),
            'impressions' => (int) ($sponsoredProduct->impressions ?? 0),
            'product_image' => $productImageUrl ?? '/placeholder-product.jpg',
            'product' => $product ? [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'price' => $product->price,
                'sale_price' => $product->sale_price,
                'image_url' => $productImageUrl ?? '/placeholder-product.jpg',
                'vendor' => $product->vendor ? ['store_name' => $product->vendor->store_name ?? 'N/A'] : null,
            ] : null,
            'vendor' => $sponsoredProduct->vendor ? ['store_name' => $sponsoredProduct->vendor->store_name ?? 'N/A'] : null,
            'created_by' => $sponsoredProduct->created_by,
        ];

        return Inertia::render('admin/sponsored-products/Show', [
            'sponsoredProduct' => $payload,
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

    /**
     * Approve a vendor-paid sponsored product (pending → approved).
     */
    public function approve(SponsoredProduct $sponsoredProduct)
    {
        $admin = auth('admin')->user();
        if (!in_array($admin->role, ['super_admin', 'admin'])) {
            abort(403, 'Only super admin and admin can approve sponsored products.');
        }

        if ($sponsoredProduct->approval_status !== 'pending') {
            return back()->withErrors(['error' => 'Only pending sponsorships can be approved.']);
        }

        $sponsoredProduct->update(['approval_status' => 'approved']);

        return back()->with('success', 'Sponsored product approved. It is now active until ' . $sponsoredProduct->end_date->format('M j, Y') . '.');
    }

    /**
     * Reject a vendor-paid sponsored product (pending → rejected).
     */
    public function reject(SponsoredProduct $sponsoredProduct)
    {
        $admin = auth('admin')->user();
        if (!in_array($admin->role, ['super_admin', 'admin'])) {
            abort(403, 'Only super admin and admin can reject sponsored products.');
        }

        if ($sponsoredProduct->approval_status !== 'pending') {
            return back()->withErrors(['error' => 'Only pending sponsorships can be rejected.']);
        }

        $sponsoredProduct->update(['approval_status' => 'rejected', 'is_active' => false]);

        return back()->with('success', 'Sponsored product rejected.');
    }
}

