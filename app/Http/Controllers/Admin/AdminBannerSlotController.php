<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BannerSlot;
use App\Models\BannerSlotPricing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class AdminBannerSlotController extends Controller
{
    public function index(): Response
    {
        try {
            // If table exists but is empty, seed default slots
            if (BannerSlot::count() === 0) {
                $this->seedDefaultSlots();
            }

            $slots = BannerSlot::with(['pricings' => function ($query) {
                $query->orderBy('display_order')->orderBy('duration_days');
            }])
            ->where('code', '!=', 'PRODUCTS_HERO_BANNER') // Exclude Products Page Hero Banner
            ->orderBy('display_order')
            ->get();

            return Inertia::render('admin/banner-slots/Index', [
                'slots' => $slots,
            ]);
        } catch (\Exception $e) {
            // Handle case where tables don't exist
            if (!Schema::hasTable('banner_slots')) {
                return Inertia::render('admin/banner-slots/Index', [
                    'slots' => [],
                    'error' => 'Banner slots table is missing. Please run: php artisan migrate',
                    'needsMigration' => true,
                ]);
            }
            throw $e;
        }
    }

    /**
     * Seed default banner slots and pricings
     */
    private function seedDefaultSlots(): void
    {
        try {
            $slots = [
                [
                    'name' => 'Main Hero Slider (Large Banner)',
                    'code' => 'HERO_MAIN_SLIDER',
                    'description' => 'Large prominent slider banner on the left side of homepage hero section. Requires both desktop and mobile versions.',
                    'desktop_width_min' => 800,
                    'desktop_width_max' => 1200,
                    'desktop_height_min' => 350,
                    'desktop_height_max' => 550,
                    'mobile_width_min' => 380,
                    'mobile_width_max' => 380,
                    'mobile_height_min' => 550,
                    'mobile_height_max' => 550,
                    'display_order' => 1,
                ],
                [
                    'name' => 'Hero Right Side - Top Banner',
                    'code' => 'HERO_SIDE_TOP',
                    'description' => 'Smaller promotional banner in the top right corner of the hero section.',
                    'desktop_width_min' => 300,
                    'desktop_width_max' => 500,
                    'desktop_height_min' => 200,
                    'desktop_height_max' => 280,
                    'mobile_width_min' => null,
                    'mobile_width_max' => null,
                    'mobile_height_min' => null,
                    'mobile_height_max' => null,
                    'display_order' => 2,
                ],
                [
                    'name' => 'Hero Right Side - Bottom Banner',
                    'code' => 'HERO_SIDE_BOTTOM',
                    'description' => 'Smaller promotional banner in the bottom right corner of the hero section.',
                    'desktop_width_min' => 300,
                    'desktop_width_max' => 500,
                    'desktop_height_min' => 200,
                    'desktop_height_max' => 280,
                    'mobile_width_min' => null,
                    'mobile_width_max' => null,
                    'mobile_height_min' => null,
                    'mobile_height_max' => null,
                    'display_order' => 3,
                ],
            ];

            foreach ($slots as $slotData) {
                $slot = BannerSlot::create($slotData);
                
                // Add default pricings for each slot
                if (Schema::hasTable('banner_slot_pricings')) {
                    $defaultPricings = [
                        ['duration_days' => 7, 'price' => 15000, 'display_order' => 1],
                        ['duration_days' => 14, 'price' => 27000, 'display_order' => 2],
                        ['duration_days' => 30, 'price' => 50000, 'display_order' => 3],
                    ];

                    foreach ($defaultPricings as $pricing) {
                        BannerSlotPricing::create(array_merge($pricing, [
                            'banner_slot_id' => $slot->id,
                        ]));
                    }
                }
            }
        } catch (\Exception $e) {
            \Log::error('Failed to seed default banner slots: ' . $e->getMessage());
        }
    }

    public function updateSlot(Request $request, BannerSlot $slot)
    {
        if (!Schema::hasTable('banner_slots')) {
            return back()->withErrors(['error' => 'Banner slots are not available yet.']);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'desktop_width_min' => 'nullable|integer|min:0',
            'desktop_width_max' => 'nullable|integer|min:0',
            'desktop_height_min' => 'nullable|integer|min:0',
            'desktop_height_max' => 'nullable|integer|min:0',
            'mobile_width_min' => 'nullable|integer|min:0',
            'mobile_width_max' => 'nullable|integer|min:0',
            'mobile_height_min' => 'nullable|integer|min:0',
            'mobile_height_max' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
            'display_order' => 'nullable|integer|min:0',
        ]);

        $slot->update($validated);

        return back()->with('success', 'Banner slot updated.');
    }

    public function storePricing(Request $request, BannerSlot $slot)
    {
        if (!Schema::hasTable('banner_slot_pricings')) {
            return back()->withErrors(['error' => 'Banner pricing is not available yet.']);
        }
        $validated = $request->validate([
            'duration_days' => 'required|integer|min:1|max:365',
            'price' => 'required|numeric|min:0',
            'is_active' => 'boolean',
            'display_order' => 'nullable|integer|min:0',
        ]);

        $slot->pricings()->create($validated);

        return back()->with('success', 'Pricing added.');
    }

    public function updatePricing(Request $request, BannerSlotPricing $pricing)
    {
        if (!Schema::hasTable('banner_slot_pricings')) {
            return back()->withErrors(['error' => 'Banner pricing is not available yet.']);
        }
        $validated = $request->validate([
            'duration_days' => 'required|integer|min:1|max:365',
            'price' => 'required|numeric|min:0',
            'is_active' => 'boolean',
            'display_order' => 'nullable|integer|min:0',
        ]);

        $pricing->update($validated);

        return back()->with('success', 'Pricing updated.');
    }

    public function destroyPricing(BannerSlotPricing $pricing)
    {
        if (!Schema::hasTable('banner_slot_pricings')) {
            return back()->withErrors(['error' => 'Banner pricing is not available yet.']);
        }
        $pricing->delete();

        return back()->with('success', 'Pricing removed.');
    }
}

