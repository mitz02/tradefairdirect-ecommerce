<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AdminPromotionPricingController extends Controller
{
    public function index(): Response
    {
        $pricingTiers = DB::table('promotion_pricing_settings')
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get();

        return Inertia::render('admin/settings/PromotionPricing', [
            'pricingTiers' => $pricingTiers,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'duration_type' => 'required|in:week,month',
            'duration_value' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
            'is_active' => 'boolean',
            'display_order' => 'nullable|integer|min:0',
        ]);

        // Check if combination already exists
        $exists = DB::table('promotion_pricing_settings')
            ->where('duration_type', $validated['duration_type'])
            ->where('duration_value', $validated['duration_value'])
            ->exists();

        if ($exists) {
            return back()->withErrors(['error' => 'This pricing tier already exists.']);
        }

        DB::table('promotion_pricing_settings')->insert([
            'duration_type' => $validated['duration_type'],
            'duration_value' => $validated['duration_value'],
            'price' => $validated['price'],
            'is_active' => $validated['is_active'] ?? true,
            'display_order' => $validated['display_order'] ?? 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Pricing tier created successfully.');
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'price' => 'required|numeric|min:0',
            'is_active' => 'boolean',
            'display_order' => 'nullable|integer|min:0',
        ]);

        DB::table('promotion_pricing_settings')
            ->where('id', $id)
            ->update([
                'price' => $validated['price'],
                'is_active' => $validated['is_active'] ?? true,
                'display_order' => $validated['display_order'] ?? 0,
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Pricing tier updated successfully.');
    }

    public function destroy($id)
    {
        DB::table('promotion_pricing_settings')->where('id', $id)->delete();

        return back()->with('success', 'Pricing tier deleted successfully.');
    }
}
