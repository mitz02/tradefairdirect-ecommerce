<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminVendorController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Vendor::with('user');

        // Search
        if ($request->has('search') && $request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('store_name', 'like', '%' . $request->search . '%')
                  ->orWhereHas('user', function ($userQuery) use ($request) {
                      $userQuery->where('name', 'like', '%' . $request->search . '%')
                                ->orWhere('email', 'like', '%' . $request->search . '%');
                  });
            });
        }

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        $vendors = $query->latest()->paginate(15);

        return Inertia::render('admin/vendors/Index', [
            'vendors' => $vendors,
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function applications(Request $request): Response
    {
        $query = Vendor::with('user')->where('status', 'pending');

        if ($request->has('search') && $request->search) {
            $query->where('store_name', 'like', '%' . $request->search . '%');
        }

        $applications = $query->latest()->paginate(15);

        return Inertia::render('admin/vendors/Applications', [
            'applications' => $applications,
            'filters' => $request->only(['search']),
        ]);
    }

    public function show(Vendor $vendor): Response
    {
        $vendor->load([
            'user',
            'products' => function ($q) {
                $q->latest()->take(10);
            },
            'orders' => function ($q) {
                $q->latest()->take(10);
            },
        ]);

        // Load reviews separately to avoid ambiguous column issue with HasManyThrough
        $reviews = \App\Models\VendorProductReview::whereHas('product', function ($q) use ($vendor) {
            $q->where('vendor_id', $vendor->id);
        })
        ->with(['product', 'buyer'])
        ->latest('vendor_product_reviews.created_at')
        ->take(10)
        ->get();

        // Add reviews to vendor object for view
        $vendor->setRelation('productReviews', $reviews);

        return Inertia::render('admin/vendors/Show', [
            'vendor' => $vendor,
        ]);
    }

    public function approve(Vendor $vendor)
    {
        $vendor->update([
            'status' => 'active',
            'is_verified' => true,
        ]);

        return back()->with('success', 'Vendor approved successfully.');
    }

    public function reject(Vendor $vendor, Request $request)
    {
        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $vendor->update([
            'status' => 'rejected',
        ]);

        return back()->with('success', 'Vendor application rejected.');
    }

    public function suspend(Vendor $vendor, Request $request)
    {
        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $vendor->update([
            'status' => 'suspended',
        ]);

        return back()->with('success', 'Vendor suspended successfully.');
    }

    public function activate(Vendor $vendor)
    {
        $vendor->update([
            'status' => 'active',
        ]);

        return back()->with('success', 'Vendor activated successfully.');
    }

    public function payouts(Vendor $vendor): Response
    {
        $payouts = $vendor->payoutRequests()->latest()->paginate(15);

        return Inertia::render('admin/vendors/Payouts', [
            'vendor' => $vendor,
            'payouts' => $payouts,
        ]);
    }
}
