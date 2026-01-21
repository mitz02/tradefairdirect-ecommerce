<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorShippingZone;
use App\Models\VendorShippingMethod;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VendorShippingController extends Controller
{
    public function index(Request $request): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        $zones = $vendor->shippingZones()
            ->with('methods')
            ->get();
        
        // Get pending shipments (orders ready to ship)
        $pendingShipments = \App\Models\Buyer\BuyerOrder::where('vendor_id', $vendor->id)
            ->whereIn('status', ['pending', 'processing', 'picked'])
            ->with(['buyer', 'items.product'])
            ->latest()
            ->paginate(15);
        
        // Get shipped orders
        $shippedOrders = \App\Models\Buyer\BuyerOrder::where('vendor_id', $vendor->id)
            ->whereIn('status', ['in_transit', 'delivered'])
            ->with(['buyer', 'items.product'])
            ->latest()
            ->paginate(15);

        return Inertia::render('vendor/orders/ShippingFulfillment', [
            'zones' => $zones,
            'pendingShipments' => [
                'data' => $pendingShipments->items(),
                'links' => $pendingShipments->linkCollection()->toArray(),
                'current_page' => $pendingShipments->currentPage(),
                'last_page' => $pendingShipments->lastPage(),
                'per_page' => $pendingShipments->perPage(),
                'total' => $pendingShipments->total(),
                'from' => $pendingShipments->firstItem(),
                'to' => $pendingShipments->lastItem(),
            ],
            'shippedOrders' => [
                'data' => $shippedOrders->items(),
                'links' => $shippedOrders->linkCollection()->toArray(),
                'current_page' => $shippedOrders->currentPage(),
                'last_page' => $shippedOrders->lastPage(),
                'per_page' => $shippedOrders->perPage(),
                'total' => $shippedOrders->total(),
                'from' => $shippedOrders->firstItem(),
                'to' => $shippedOrders->lastItem(),
            ],
        ]);
    }

    public function storeZone(Request $request)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'regions' => 'required|array',
        ]);

        $validated['vendor_id'] = $vendor->id;

        VendorShippingZone::create($validated);

        return back()->with('success', 'Shipping zone created successfully.');
    }

    public function storeMethod(Request $request)
    {
        $validated = $request->validate([
            'zone_id' => 'required|exists:vendor_shipping_zones,id',
            'name' => 'required|string|max:255',
            'type' => 'required|in:flat_rate,free_shipping,local_pickup',
            'cost' => 'nullable|numeric|min:0',
            'min_order' => 'nullable|numeric|min:0',
        ]);

        VendorShippingMethod::create($validated);

        return back()->with('success', 'Shipping method created successfully.');
    }

    public function updateMethod(Request $request, VendorShippingMethod $vendorShippingMethod)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:flat_rate,free_shipping,local_pickup',
            'cost' => 'nullable|numeric|min:0',
            'min_order' => 'nullable|numeric|min:0',
        ]);

        $vendorShippingMethod->update($validated);

        return back()->with('success', 'Shipping method updated successfully.');
    }

    public function destroyMethod(VendorShippingMethod $vendorShippingMethod)
    {
        $vendorShippingMethod->delete();

        return back()->with('success', 'Shipping method deleted successfully.');
    }
}

