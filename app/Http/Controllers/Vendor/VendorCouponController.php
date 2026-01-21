<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorCoupon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VendorCouponController extends Controller
{
    public function index(): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        // vendor_id in vendor_coupons references users.id, not vendors.id
        $coupons = VendorCoupon::where('vendor_id', $user->id)
            ->latest()
            ->paginate(15);

        return Inertia::render('vendor/Coupons', [
            'coupons' => $coupons,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('vendor/coupons/CreateCoupon');
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:vendor_coupons,code',
            'discount_type' => 'required|in:percentage,fixed',
            'value' => 'required|numeric|min:0',
            'minimum_amount' => 'nullable|numeric|min:0',
            'maximum_discount' => 'nullable|numeric|min:0',
            'usage_limit' => 'nullable|integer|min:1',
            'expires_at' => 'nullable|date|after:today',
            'is_active' => 'boolean',
        ]);

        // vendor_id in vendor_coupons references users.id, not vendors.id
        $validated['vendor_id'] = $user->id;
        $validated['used_count'] = 0;

        VendorCoupon::create($validated);

        return redirect()->route('vendor.coupons.index')
            ->with('success', 'Coupon created successfully.');
    }

    public function edit(VendorCoupon $vendorCoupon): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        // vendor_id in vendor_coupons references users.id, not vendors.id
        if (!$vendor || $vendorCoupon->vendor_id !== $user->id) {
            abort(403);
        }

        return Inertia::render('vendor/coupons/CreateCoupon', [
            'coupon' => $vendorCoupon,
        ]);
    }

    public function update(Request $request, VendorCoupon $vendorCoupon)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        // vendor_id in vendor_coupons references users.id, not vendors.id
        if (!$vendor || $vendorCoupon->vendor_id !== $user->id) {
            abort(403);
        }

        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:vendor_coupons,code,' . $vendorCoupon->id,
            'discount_type' => 'required|in:percentage,fixed',
            'value' => 'required|numeric|min:0',
            'minimum_amount' => 'nullable|numeric|min:0',
            'maximum_discount' => 'nullable|numeric|min:0',
            'usage_limit' => 'nullable|integer|min:1',
            'expires_at' => 'nullable|date|after:today',
            'is_active' => 'boolean',
        ]);

        // Ensure vendor_id cannot be changed (vendor_id references users.id)
        $validated['vendor_id'] = $user->id;
        
        $vendorCoupon->update($validated);

        return redirect()->route('vendor.coupons.index')
            ->with('success', 'Coupon updated successfully.');
    }

    public function destroy(VendorCoupon $vendorCoupon)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        // vendor_id in vendor_coupons references users.id, not vendors.id
        if (!$vendor || $vendorCoupon->vendor_id !== $user->id) {
            abort(403);
        }

        $vendorCoupon->delete();

        return redirect()->route('vendor.coupons.index')
            ->with('success', 'Coupon deleted successfully.');
    }

    public function show(VendorCoupon $vendorCoupon): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        // vendor_id in vendor_coupons references users.id, not vendors.id
        if (!$vendor || $vendorCoupon->vendor_id !== $user->id) {
            abort(403);
        }

        return Inertia::render('vendor/coupons/ShowCoupon', [
            'coupon' => $vendorCoupon,
        ]);
    }
}

