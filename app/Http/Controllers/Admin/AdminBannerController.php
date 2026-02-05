<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BannerSlot;
use App\Models\VendorBanner;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class AdminBannerController extends Controller
{
    /**
     * Admin-created banners (vendor_id null): list + slot picker for create.
     */
    public function index(): Response
    {
        $banners = VendorBanner::with('bannerSlot')
            ->whereNull('vendor_id')
            ->latest()
            ->get();

        $slotCodes = [
            'HERO_MAIN_SLIDER',
            'HERO_SIDE_TOP',
            'HERO_SIDE_BOTTOM',
            'PRODUCTS_HERO_BANNER',
            'PRODUCTS_HERO_BANNER_1',
            'HOMEPAGE_ADVERT_ONE_COLUMN',
            'HOMEPAGE_ADVERT_TWO_COLUMN_LEFT',
            'HOMEPAGE_ADVERT_TWO_COLUMN_RIGHT',
        ];
        $slots = BannerSlot::whereIn('code', $slotCodes)
            ->where('is_active', true)
            ->orderBy('display_order')
            ->orderBy('name')
            ->get();

        $slotsWithDims = $slots->map(function ($slot) {
            $dims = $this->getSlotDimensions($slot);
            return [
                'id' => $slot->id,
                'name' => $slot->name,
                'code' => $slot->code,
                'description' => $slot->description,
                'dimensions' => $dims,
            ];
        });

        return Inertia::render('admin/admin-banners/Index', [
            'banners' => $banners,
            'slots' => $slotsWithDims,
        ]);
    }

    /**
     * Admin banner customizer (same UI as vendor). Dimensions from query or slot.
     */
    public function customizer(Request $request): Response
    {
        $slotCode = $request->input('slot_code');
        $slot = $slotCode ? BannerSlot::where('code', $slotCode)->first() : null;
        if (!$slot) {
            return redirect()->route('admin.admin-banners.index')
                ->with('error', 'Invalid or missing slot. Choose a slot from Admin Banners.');
        }

        $d = $this->getSlotDimensions($slot);
        $desktop = [$d['desktop']['minWidth'], $d['desktop']['maxWidth'], $d['desktop']['minHeight'], $d['desktop']['maxHeight']];
        $mobile = [$d['mobile']['minWidth'], $d['mobile']['maxWidth'], $d['mobile']['minHeight'], $d['mobile']['maxHeight']];

        // Admin: no dimension threshold — use highest dimensions only (min = max = max value)
        $desktopMaxW = (int) $request->input('desktop_max_w', $desktop[1]);
        $desktopMaxH = (int) $request->input('desktop_max_h', $desktop[3]);
        $mobileMaxW = (int) $request->input('mobile_max_w', $mobile[1]);
        $mobileMaxH = (int) $request->input('mobile_max_h', $mobile[3]);

        $dimensions = [
            'desktop' => [
                'minWidth' => $desktopMaxW,
                'maxWidth' => $desktopMaxW,
                'minHeight' => $desktopMaxH,
                'maxHeight' => $desktopMaxH,
            ],
            'mobile' => [
                'minWidth' => $mobileMaxW,
                'maxWidth' => $mobileMaxW,
                'minHeight' => $mobileMaxH,
                'maxHeight' => $mobileMaxH,
            ],
            'bannerId' => null,
            'slotCode' => $slot->code,
        ];

        return Inertia::render('admin/banner-customizer/Index', [
            'products' => [],
            'existingConfig' => null,
            'dimensions' => $dimensions,
            'saveUrl' => route('admin.banner-customizer.save'),
            'redirectUrl' => route('admin.admin-banners.index'),
        ]);
    }

    /**
     * Save admin-created banner (vendor_id null). Same validation as vendor customizer.
     */
    public function saveCustomizer(Request $request)
    {
        $validated = $request->validate([
            'slot_code' => 'required|string',
            'textElements' => 'required|string',
            'overlay' => 'required|string',
            'buttons' => 'required|string',
            'background_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'background_image_mobile' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'background_color' => 'nullable|string|max:7',
            'background_color_mobile' => 'nullable|string|max:7',
        ]);

        $slot = BannerSlot::where('code', $validated['slot_code'])->first();
        if (!$slot) {
            return back()->withErrors(['error' => 'Invalid banner slot selected.']);
        }

        $desktopImage = $request->file('background_image');
        $backgroundColor = $request->input('background_color');
        $backgroundColorMobile = $request->input('background_color_mobile');

        if (!$desktopImage && empty(trim($backgroundColor ?? ''))) {
            return back()->withErrors(['error' => 'Please provide a desktop background image or background color.']);
        }

        $textElements = json_decode($validated['textElements'], true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($textElements)) {
            return back()->withErrors(['error' => 'Invalid text elements data.']);
        }
        foreach ($textElements as $i => $el) {
            if (isset($el['color']) && !preg_match('/^#[0-9A-Fa-f]{6}$/', $el['color'])) {
                return back()->withErrors(['error' => "Text element " . ($i + 1) . " has invalid color format."]);
            }
            if (isset($el['x']) && is_numeric($el['x']) && ($el['x'] < -10 || $el['x'] > 110)) {
                return back()->withErrors(['error' => "Text element " . ($i + 1) . " X position must be -10–110."]);
            }
            if (isset($el['y']) && is_numeric($el['y']) && ($el['y'] < -10 || $el['y'] > 110)) {
                return back()->withErrors(['error' => "Text element " . ($i + 1) . " Y position must be -10–110."]);
            }
            if (isset($el['fontSize']) && ($el['fontSize'] < 8 || $el['fontSize'] > 200)) {
                return back()->withErrors(['error' => "Text element " . ($i + 1) . " font size must be 8–200px."]);
            }
        }

        $overlay = json_decode($validated['overlay'], true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($overlay)) {
            return back()->withErrors(['error' => 'Invalid overlay data.']);
        }
        $buttons = json_decode($validated['buttons'], true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($buttons)) {
            return back()->withErrors(['error' => 'Invalid buttons data.']);
        }
        if (count($buttons) > 2) {
            return back()->withErrors(['buttons' => 'Maximum 2 buttons allowed.']);
        }

        $dims = $this->getSlotDimensions($slot);
        $desktopPath = null;
        if ($desktopImage) {
            $this->validateImageDimensions($desktopImage, [
                $dims['desktop']['minWidth'],
                $dims['desktop']['maxWidth'],
                $dims['desktop']['minHeight'],
                $dims['desktop']['maxHeight'],
            ], 'background_image');
            $desktopPath = $desktopImage->store('vendor-banners', 'public');
        }

        $mobileImage = $request->file('background_image_mobile');
        $mobilePath = null;
        if ($mobileImage) {
            $mobileBounds = [
                $dims['mobile']['minWidth'],
                $dims['mobile']['maxWidth'],
                $dims['mobile']['minHeight'],
                $dims['mobile']['maxHeight'],
            ];
            $this->validateImageDimensions($mobileImage, $mobileBounds, 'background_image_mobile');
            $mobilePath = $mobileImage->store('vendor-banners', 'public');
        } elseif ($dims['requiresMobile'] && !$mobileImage && empty(trim($backgroundColorMobile ?? ''))) {
            return back()->withErrors(['background_image_mobile' => 'Mobile banner image or background color is required for this slot.']);
        }

        $title = isset($textElements[0]['text']) ? substr(strip_tags($textElements[0]['text']), 0, 255) : 'Admin Banner';
        $subtitle = isset($textElements[1]['text']) ? substr(strip_tags($textElements[1]['text']), 0, 255) : null;
        $buttonText = isset($buttons[0]['text']) ? substr($buttons[0]['text'], 0, 100) : null;
        $buttonLink = null;
        if (!empty($buttons[0])) {
            $b = $buttons[0];
            if (!empty($b['link'])) {
                $buttonLink = substr($b['link'], 0, 500);
            } elseif (($b['linkType'] ?? '') === 'url' && !empty($b['url'])) {
                $buttonLink = substr($b['url'], 0, 500);
            }
        }

        $bannerConfig = [
            'textElements' => $textElements,
            'overlay' => $overlay,
            'buttons' => $buttons,
            'background_image' => $desktopPath,
            'background_image_mobile' => $mobilePath,
            'background_color' => preg_match('/^#[0-9A-Fa-f]{6}$/', $backgroundColor ?? '') ? $backgroundColor : null,
            'background_color_mobile' => preg_match('/^#[0-9A-Fa-f]{6}$/', $backgroundColorMobile ?? '') ? $backgroundColorMobile : null,
        ];

        VendorBanner::create([
            'vendor_id' => null,
            'banner_slot_id' => $slot->id,
            'title' => $title,
            'subtitle' => $subtitle,
            'button_text' => $buttonText,
            'button_link' => $buttonLink,
            'desktop_image' => $desktopPath,
            'mobile_image' => $mobilePath,
            'duration_days' => 365,
            'price' => 0,
            'status' => 'pending',
            'payment_status' => 'paid',
            'starts_at' => null,
            'ends_at' => null,
            'settings' => ['banner_config' => $bannerConfig],
        ]);

        return redirect()->route('admin.admin-banners.index')
            ->with('success', 'Banner created. Activate it to show on homepage or products page.');
    }

    public function activate(VendorBanner $banner)
    {
        if ($banner->vendor_id !== null) {
            return back()->withErrors(['error' => 'Only admin-created banners can be activated here.']);
        }
        $now = Carbon::now();
        $durationDays = (int) ($banner->duration_days ?? 365);
        $endsAt = $now->copy()->addDays($durationDays);
        $banner->update([
            'status' => 'approved',
            'payment_status' => 'paid',
            'starts_at' => $now,
            'ends_at' => $endsAt,
        ]);
        return back()->with('success', 'Banner activated. It will show on ' . $this->placementLabel($banner) . ' until ' . $endsAt->format('M j, Y') . '.');
    }

    public function deactivate(VendorBanner $banner)
    {
        if ($banner->vendor_id !== null) {
            return back()->withErrors(['error' => 'Only admin-created banners can be deactivated here.']);
        }
        $banner->update(['ends_at' => Carbon::now()]);
        return back()->with('success', 'Banner deactivated.');
    }

    public function destroy(VendorBanner $banner)
    {
        if ($banner->vendor_id !== null) {
            return back()->withErrors(['error' => 'Only admin-created banners can be deleted here.']);
        }
        if ($banner->desktop_image) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($banner->desktop_image);
        }
        if ($banner->mobile_image) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($banner->mobile_image);
        }
        $banner->delete();
        return back()->with('success', 'Banner deleted.');
    }

    private function placementLabel(VendorBanner $banner): string
    {
        $code = $banner->bannerSlot->code ?? '';
        if (in_array($code, ['HERO_MAIN_SLIDER', 'HERO_SIDE_TOP', 'HERO_SIDE_BOTTOM'], true)) {
            return 'the homepage';
        }
        if (in_array($code, ['PRODUCTS_HERO_BANNER', 'PRODUCTS_HERO_BANNER_1'], true)) {
            return 'the products page';
        }
        return 'the site';
    }

    private function validateImageDimensions($image, array $bounds, string $field): void
    {
        [$minW, $maxW, $minH, $maxH] = array_pad($bounds, 4, 0);
        if (!$minW || !$maxW || !$minH || !$maxH) {
            return;
        }
        $info = getimagesize($image->getPathname());
        $w = $info[0] ?? 0;
        $h = $info[1] ?? 0;
        if ($w < $minW || $w > $maxW || $h < $minH || $h > $maxH) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $field => "Image dimensions must be between {$minW}x{$minH}px and {$maxW}x{$maxH}px. Your image is {$w}x{$h}px.",
            ]);
        }
    }

    /**
     * Build dimensions array from slot DB fields (admin can edit dimensions in Banner Slots).
     */
    private function getSlotDimensions(BannerSlot $slot): array
    {
        return [
            'desktop' => [
                'minWidth'  => (int) ($slot->desktop_width_min ?? 800),
                'maxWidth'  => (int) ($slot->desktop_width_max ?? 1200),
                'minHeight' => (int) ($slot->desktop_height_min ?? 350),
                'maxHeight' => (int) ($slot->desktop_height_max ?? 550),
            ],
            'mobile' => [
                'minWidth'  => $slot->mobile_width_min !== null ? (int) $slot->mobile_width_min : (int) ($slot->desktop_width_min ?? 360),
                'maxWidth'  => $slot->mobile_width_max !== null ? (int) $slot->mobile_width_max : (int) ($slot->desktop_width_max ?? 540),
                'minHeight' => $slot->mobile_height_min !== null ? (int) $slot->mobile_height_min : (int) ($slot->desktop_height_min ?? 240),
                'maxHeight' => $slot->mobile_height_max !== null ? (int) $slot->mobile_height_max : (int) ($slot->desktop_height_max ?? 360),
            ],
            'requiresMobile' => $slot->mobile_width_min !== null || $slot->mobile_height_min !== null,
        ];
    }

    /**
     * Create banner form: upload desktop + mobile images (exact dimensions from slot).
     */
    public function create(Request $request): Response
    {
        $slotCode = $request->input('slot_code');
        $slot = $slotCode ? BannerSlot::where('code', $slotCode)->where('is_active', true)->first() : null;
        if (!$slot) {
            return redirect()->route('admin.admin-banners.index')
                ->with('error', 'Select a slot from Admin Banners to create a banner.');
        }
        $dimensions = $this->getSlotDimensions($slot);
        return Inertia::render('admin/admin-banners/Create', [
            'slot' => [
                'id'   => $slot->id,
                'name' => $slot->name,
                'code' => $slot->code,
                'description' => $slot->description,
                'dimensions' => $dimensions,
            ],
        ]);
    }

    /**
     * Store admin banner: validate images against slot dimensions, save.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'slot_code' => 'required|string',
            'title' => 'nullable|string|max:255',
            'desktop_image' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
            'mobile_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $slot = BannerSlot::where('code', $validated['slot_code'])->first();
        if (!$slot) {
            return back()->withErrors(['slot_code' => 'Invalid slot.']);
        }

        $dims = $this->getSlotDimensions($slot);
        $desktopBounds = [
            $dims['desktop']['minWidth'],
            $dims['desktop']['maxWidth'],
            $dims['desktop']['minHeight'],
            $dims['desktop']['maxHeight'],
        ];
        $this->validateImageDimensions($request->file('desktop_image'), $desktopBounds, 'desktop_image');

        $desktopPath = $request->file('desktop_image')->store('vendor-banners', 'public');

        $mobilePath = null;
        if ($request->hasFile('mobile_image')) {
            $mobileBounds = [
                $dims['mobile']['minWidth'],
                $dims['mobile']['maxWidth'],
                $dims['mobile']['minHeight'],
                $dims['mobile']['maxHeight'],
            ];
            $this->validateImageDimensions($request->file('mobile_image'), $mobileBounds, 'mobile_image');
            $mobilePath = $request->file('mobile_image')->store('vendor-banners', 'public');
        } elseif ($dims['requiresMobile']) {
            return back()->withErrors(['mobile_image' => 'This slot requires a mobile image. Upload an image with the exact dimensions shown.']);
        }

        VendorBanner::create([
            'vendor_id' => null,
            'banner_slot_id' => $slot->id,
            'title' => $validated['title'] ?? $slot->name . ' Banner',
            'desktop_image' => $desktopPath,
            'mobile_image' => $mobilePath,
            'duration_days' => 365,
            'price' => 0,
            'status' => 'approved',
            'payment_status' => 'paid',
            'starts_at' => null,
            'ends_at' => null,
        ]);

        return redirect()->route('admin.admin-banners.index')->with('success', 'Banner created. Activate it to show on the site.');
    }

    /**
     * Edit banner form: replace desktop/mobile images (dimensions from slot).
     */
    public function editBanner(VendorBanner $banner): Response
    {
        if ($banner->vendor_id !== null) {
            return redirect()->route('admin.admin-banners.index')->with('error', 'Only admin-created banners can be edited here.');
        }
        $banner->load('bannerSlot');
        $slot = $banner->bannerSlot;
        if (!$slot) {
            return redirect()->route('admin.admin-banners.index')->with('error', 'Banner slot not found.');
        }
        $dimensions = $this->getSlotDimensions($slot);
        return Inertia::render('admin/admin-banners/Edit', [
            'banner' => [
                'id' => $banner->id,
                'title' => $banner->title,
                'desktop_image' => $banner->desktop_image ? asset('storage/' . $banner->desktop_image) : null,
                'mobile_image' => $banner->mobile_image ? asset('storage/' . $banner->mobile_image) : null,
                'banner_slot' => [
                    'id' => $slot->id,
                    'name' => $slot->name,
                    'code' => $slot->code,
                    'dimensions' => $dimensions,
                ],
            ],
        ]);
    }

    /**
     * Update admin banner: optional new desktop/mobile images, validate dimensions.
     */
    public function updateBanner(Request $request, VendorBanner $banner)
    {
        if ($banner->vendor_id !== null) {
            return redirect()->route('admin.admin-banners.index')->with('error', 'Only admin-created banners can be updated here.');
        }

        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'desktop_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'mobile_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $banner->load('bannerSlot');
        $slot = $banner->bannerSlot;
        if (!$slot) {
            return back()->withErrors(['error' => 'Banner slot not found.']);
        }

        $dims = $this->getSlotDimensions($slot);

        if ($request->hasFile('desktop_image')) {
            $desktopBounds = [
                $dims['desktop']['minWidth'],
                $dims['desktop']['maxWidth'],
                $dims['desktop']['minHeight'],
                $dims['desktop']['maxHeight'],
            ];
            $this->validateImageDimensions($request->file('desktop_image'), $desktopBounds, 'desktop_image');
            if ($banner->desktop_image) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($banner->desktop_image);
            }
            $banner->desktop_image = $request->file('desktop_image')->store('vendor-banners', 'public');
        }

        if ($request->hasFile('mobile_image')) {
            $mobileBounds = [
                $dims['mobile']['minWidth'],
                $dims['mobile']['maxWidth'],
                $dims['mobile']['minHeight'],
                $dims['mobile']['maxHeight'],
            ];
            $this->validateImageDimensions($request->file('mobile_image'), $mobileBounds, 'mobile_image');
            if ($banner->mobile_image) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($banner->mobile_image);
            }
            $banner->mobile_image = $request->file('mobile_image')->store('vendor-banners', 'public');
        }

        if (array_key_exists('title', $validated)) {
            $banner->title = $validated['title'] ?? $banner->title;
        }
        $banner->save();

        return redirect()->route('admin.admin-banners.index')->with('success', 'Banner updated.');
    }
}
