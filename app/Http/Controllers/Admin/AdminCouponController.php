<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VendorCoupon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminCouponController extends Controller
{
    public function index(Request $request): Response
    {
        $query = VendorCoupon::with('vendor');

        if ($request->has('search') && $request->search) {
            $query->where('code', 'like', '%' . $request->search . '%');
        }

        $coupons = $query->latest()->paginate(15);

        return Inertia::render('admin/coupons/Index', [
            'coupons' => $coupons,
            'filters' => $request->only(['search']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/coupons/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:vendor_coupons,code',
            'discount_type' => 'required|in:percentage,fixed',
            'value' => 'required|numeric|min:0',
            'minimum_amount' => 'nullable|numeric|min:0',
            'maximum_discount' => 'nullable|numeric|min:0',
            'usage_limit' => 'nullable|integer|min:1',
            'expires_at' => 'nullable|date|after:today',
            'is_active' => 'boolean',
            'vendor_id' => 'nullable|exists:users,id', // null = platform-wide (works on all products)
        ]);

        // Ensure vendor_id is null for platform-wide coupons
        if (empty($validated['vendor_id']) || $validated['vendor_id'] === '') {
            $validated['vendor_id'] = null;
        }

        $validated['used_count'] = 0;

        VendorCoupon::create($validated);

        return redirect()->route('admin.coupons.index')
            ->with('success', 'Coupon created successfully.');
    }

    public function show(VendorCoupon $coupon): Response
    {
        $coupon->load('vendor');

        return Inertia::render('admin/coupons/Show', [
            'coupon' => $coupon,
        ]);
    }

    public function update(Request $request, VendorCoupon $coupon)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:vendor_coupons,code,' . $coupon->id,
            'discount_type' => 'required|in:percentage,fixed',
            'value' => 'required|numeric|min:0',
            'minimum_amount' => 'nullable|numeric|min:0',
            'maximum_discount' => 'nullable|numeric|min:0',
            'usage_limit' => 'nullable|integer|min:1',
            'expires_at' => 'nullable|date|after:today',
            'is_active' => 'boolean',
            'vendor_id' => 'nullable|exists:users,id',
        ]);

        $coupon->update($validated);

        return back()->with('success', 'Coupon updated successfully.');
    }

    public function destroy(VendorCoupon $coupon)
    {
        $coupon->delete();

        return back()->with('success', 'Coupon deleted successfully.');
    }
}
