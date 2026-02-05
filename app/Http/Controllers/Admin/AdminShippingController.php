<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShippingSetting;
use App\Models\Buyer\BuyerOrder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminShippingController extends Controller
{
    public function index(): Response
    {
        $setting = ShippingSetting::get();

        $stats = [
            'average_delivery_distance_km' => (float) BuyerOrder::whereNotNull('distance_km')
                ->where('distance_km', '>', 0)
                ->avg('distance_km'),
            'total_shipping_revenue' => (float) BuyerOrder::where('payment_status', 'paid')
                ->sum('shipping_cost'),
            'orders_with_shipping' => BuyerOrder::where('payment_status', 'paid')
                ->where('shipping_cost', '>', 0)
                ->count(),
        ];

        return Inertia::render('admin/settings/Shipping', [
            'shipping' => [
                'id' => $setting->id,
                'shop_name' => $setting->shop_name,
                'shop_address' => $setting->shop_address,
                'shop_latitude' => (float) $setting->shop_latitude,
                'shop_longitude' => (float) $setting->shop_longitude,
                'base_shipping_fee' => (float) $setting->base_shipping_fee,
                'price_per_km' => (float) $setting->price_per_km,
                'price_per_kg' => (float) ($setting->price_per_kg ?? 100),
                'max_delivery_radius_km' => (float) $setting->max_delivery_radius_km,
                'free_delivery_radius_km' => $setting->free_delivery_radius_km ? (float) $setting->free_delivery_radius_km : null,
                'shipping_enabled' => $setting->shipping_enabled,
                'estimated_delivery_days_min' => (int) $setting->estimated_delivery_days_min,
                'estimated_delivery_days_max' => (int) $setting->estimated_delivery_days_max,
                'tax_percentage' => (float) ($setting->tax_percentage ?? 7.5),
            ],
            'stats' => $stats,
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'shop_name' => 'required|string|max:255',
            'shop_address' => 'required|string|max:500',
            'shop_latitude' => 'required|numeric|between:-90,90',
            'shop_longitude' => 'required|numeric|between:-180,180',
            'base_shipping_fee' => 'required|numeric|min:0',
            'price_per_km' => 'required|numeric|min:0',
            'price_per_kg' => 'nullable|numeric|min:0',
            'max_delivery_radius_km' => 'required|numeric|min:1',
            'free_delivery_radius_km' => 'nullable|numeric|min:0',
            'shipping_enabled' => 'boolean',
            'estimated_delivery_days_min' => 'required|integer|min:0',
            'estimated_delivery_days_max' => 'required|integer|min:1',
            'tax_percentage' => 'required|numeric|min:0|max:100',
        ]);

        if (isset($validated['free_delivery_radius_km']) && $validated['free_delivery_radius_km'] > $validated['max_delivery_radius_km']) {
            return back()->withErrors(['free_delivery_radius_km' => 'Free delivery radius cannot exceed max delivery radius.']);
        }

        $setting = ShippingSetting::get();
        $setting->update($validated);

        return redirect()->route('admin.settings.shipping')
            ->with('success', 'Shipping settings updated successfully.');
    }
}
