<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BannerSlot;
use App\Models\HomepageSection;
use App\Models\VendorBanner;
use App\Models\VendorProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AdminHomepageSectionController extends Controller
{
    public function index(Request $request): Response
    {
        $sections = HomepageSection::withCount('products')
            ->withCount('sectionBanners')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'slug' => $s->slug,
                'description' => $s->description,
                'image' => $s->image ? asset('storage/' . $s->image) : null,
                'is_active' => $s->is_active,
                'sort_order' => $s->sort_order,
                'layout' => $s->layout ?? 'trending',
                'section_type' => $s->section_type ?? 'products',
                'advert_layout' => $s->advert_layout ?? null,
                'icon' => $s->icon ?? null,
                'products_count' => $s->products_count,
                'section_banners_count' => $s->section_banners_count ?? 0,
            ]);

        return Inertia::render('admin/homepage-sections/Index', [
            'sections' => $sections,
        ]);
    }

    public function create(): Response
    {
        $existingSections = HomepageSection::orderBy('sort_order')->orderBy('name')
            ->get(['id', 'name', 'sort_order'])
            ->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'sort_order' => (int) $s->sort_order])
            ->values()
            ->all();

        $advertBannerSlots = $this->getAdvertBannerSlots();

        return Inertia::render('admin/homepage-sections/Create', [
            'existingSections' => $existingSections,
            'advertBannerSlots' => $advertBannerSlots,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:homepage_sections,slug',
            'description' => 'nullable|string',
            'image' => 'nullable|image|max:2048',
            'is_active' => 'boolean',
            'section_type' => 'nullable|in:products,advert_banner',
            'advert_layout' => 'nullable|in:one_column,two_column',
            'layout' => 'nullable|in:featured,trending',
            'icon' => 'nullable|string|max:128',
            'position' => 'nullable|in:top,end,after',
            'position_after_id' => 'nullable|integer|exists:homepage_sections,id',
        ]);

        $slug = $validated['slug'] ?? Str::slug($validated['name']);
        $slug = HomepageSection::where('slug', $slug)->exists() ? $slug . '-' . time() : $slug;

        $sortOrder = $this->resolveSortOrderForNewSection(
            $validated['position'] ?? 'end',
            $validated['position_after_id'] ?? null
        );

        $sectionType = $validated['section_type'] ?? 'products';
        $advertLayout = $sectionType === 'advert_banner' ? ($validated['advert_layout'] ?? 'one_column') : null;

        $section = new HomepageSection();
        $section->name = $validated['name'];
        $section->slug = $slug;
        $section->description = $validated['description'] ?? null;
        $section->is_active = $validated['is_active'] ?? false;
        $section->sort_order = $sortOrder;
        $section->section_type = $sectionType;
        $section->advert_layout = $advertLayout;
        $section->layout = $sectionType === 'products' ? ($validated['layout'] ?? 'trending') : 'trending';
        $section->icon = $validated['icon'] ?? null;

        if ($request->hasFile('image')) {
            $section->image = $request->file('image')->store('homepage-sections', 'public');
        }

        $section->save();

        $msg = $sectionType === 'advert_banner'
            ? 'Section created. Assign banner(s) below.'
            : 'Section created. Add products below.';

        return redirect()->route('admin.homepage-sections.edit', $section)
            ->with('success', $msg);
    }

    /**
     * Resolve sort_order for a new section based on position (top / end / after section).
     */
    private function resolveSortOrderForNewSection(?string $position, ?int $positionAfterId): int
    {
        $position = $position ?? 'end';

        if ($position === 'top') {
            HomepageSection::query()->increment('sort_order');
            return 0;
        }

        if ($position === 'after' && $positionAfterId) {
            $after = HomepageSection::find($positionAfterId);
            if ($after !== null) {
                $newOrder = (int) $after->sort_order + 1;
                HomepageSection::where('sort_order', '>=', $newOrder)->increment('sort_order');
                return $newOrder;
            }
        }

        return (int) HomepageSection::max('sort_order') + 1;
    }

    public function addProducts(HomepageSection $homepageSection): Response
    {
        return Inertia::render('admin/homepage-sections/AddProducts', [
            'section' => [
                'id' => $homepageSection->id,
                'name' => $homepageSection->name,
                'slug' => $homepageSection->slug,
            ],
        ]);
    }

    public function edit(HomepageSection $homepageSection): Response
    {
        $section = $homepageSection->load([
            'products' => fn ($q) => $q->orderByPivot('sort_order'),
            'sectionBanners',
        ]);

        $products = $section->products->map(function ($p) {
            $image = $p->getFirstImageUrl();
            if ($image && !str_starts_with($image, 'http') && !str_starts_with($image, '/')) {
                $image = '/storage/' . $image;
            }
            return [
                'id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'price' => (float) $p->price,
                'sale_price' => $p->sale_price ? (float) $p->sale_price : null,
                'image' => $image ?? null,
                'pivot_sort_order' => $p->pivot->sort_order ?? 0,
            ];
        });

        $sectionBanners = $section->sectionBanners->map(fn ($b) => [
            'id' => $b->id,
            'title' => $b->title,
            'position' => $b->pivot->position ?? 'single',
            'desktop_image' => $b->desktop_image ? asset('storage/' . $b->desktop_image) : null,
            'mobile_image' => $b->mobile_image ? asset('storage/' . $b->mobile_image) : null,
        ])->values()->all();

        $advertBannerSlots = $this->getAdvertBannerSlots();
        $availableBannersBySlot = $this->getAvailableAdvertBannersBySlot();

        return Inertia::render('admin/homepage-sections/Edit', [
            'section' => [
                'id' => $section->id,
                'name' => $section->name,
                'slug' => $section->slug,
                'description' => $section->description,
                'image' => $section->image ? asset('storage/' . $section->image) : null,
                'is_active' => $section->is_active,
                'sort_order' => $section->sort_order,
                'layout' => $section->layout ?? 'trending',
                'section_type' => $section->section_type ?? 'products',
                'advert_layout' => $section->advert_layout ?? null,
                'icon' => $section->icon ?? null,
            ],
            'products' => $products,
            'sectionBanners' => $sectionBanners,
            'advertBannerSlots' => $advertBannerSlots,
            'availableBannersBySlot' => $availableBannersBySlot,
        ]);
    }

    public function update(Request $request, HomepageSection $homepageSection)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:homepage_sections,slug,' . $homepageSection->id,
            'description' => 'nullable|string',
            'image' => 'nullable|image|max:2048',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
            'layout' => 'nullable|in:featured,trending',
            'section_type' => 'nullable|in:products,advert_banner',
            'advert_layout' => 'nullable|in:one_column,two_column',
            'icon' => 'nullable|string|max:128',
            'banner_id' => 'nullable|exists:vendor_banners,id',
            'banner_left_id' => 'nullable|exists:vendor_banners,id',
            'banner_right_id' => 'nullable|exists:vendor_banners,id',
        ]);

        $homepageSection->name = $validated['name'];
        if (!empty($validated['slug'])) {
            $homepageSection->slug = $validated['slug'];
        }
        $homepageSection->description = $validated['description'] ?? null;
        $homepageSection->is_active = $validated['is_active'] ?? $homepageSection->is_active;
        if (isset($validated['sort_order'])) {
            $homepageSection->sort_order = $validated['sort_order'];
        }
        if (array_key_exists('layout', $validated)) {
            $homepageSection->layout = $validated['layout'] ?? 'trending';
        }
        if (array_key_exists('section_type', $validated)) {
            $homepageSection->section_type = $validated['section_type'] ?? 'products';
        }
        if (array_key_exists('advert_layout', $validated)) {
            $homepageSection->advert_layout = $validated['advert_layout'];
        }
        if (array_key_exists('icon', $validated)) {
            $homepageSection->icon = $validated['icon'] ?? null;
        }

        if ($request->hasFile('image')) {
            if ($homepageSection->image) {
                Storage::disk('public')->delete($homepageSection->image);
            }
            $homepageSection->image = $request->file('image')->store('homepage-sections', 'public');
        }

        $homepageSection->save();

        // Sync advert banners
        if (($homepageSection->section_type ?? 'products') === 'advert_banner') {
            $sync = [];
            if (($homepageSection->advert_layout ?? '') === 'one_column' && !empty($validated['banner_id'])) {
                $sync[$validated['banner_id']] = ['position' => 'single', 'sort_order' => 0];
            }
            if (($homepageSection->advert_layout ?? '') === 'two_column') {
                if (!empty($validated['banner_left_id'])) {
                    $sync[$validated['banner_left_id']] = ['position' => 'left', 'sort_order' => 0];
                }
                if (!empty($validated['banner_right_id'])) {
                    $sync[$validated['banner_right_id']] = ['position' => 'right', 'sort_order' => 1];
                }
            }
            $homepageSection->sectionBanners()->sync($sync);
        } else {
            $homepageSection->sectionBanners()->detach();
        }

        return back()->with('success', 'Section updated.');
    }

    private function getAdvertBannerSlots(): array
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('banner_slots')) {
            return [];
        }
        return BannerSlot::whereIn('code', [
            'HOMEPAGE_ADVERT_ONE_COLUMN',
            'HOMEPAGE_ADVERT_TWO_COLUMN_LEFT',
            'HOMEPAGE_ADVERT_TWO_COLUMN_RIGHT',
        ])->orderBy('display_order')->get()->map(fn ($s) => [
            'id' => $s->id,
            'name' => $s->name,
            'code' => $s->code,
            'desktop_width_min' => $s->desktop_width_min,
            'desktop_width_max' => $s->desktop_width_max,
            'desktop_height_min' => $s->desktop_height_min,
            'desktop_height_max' => $s->desktop_height_max,
            'mobile_width_min' => $s->mobile_width_min,
            'mobile_width_max' => $s->mobile_width_max,
            'mobile_height_min' => $s->mobile_height_min,
            'mobile_height_max' => $s->mobile_height_max,
        ])->values()->all();
    }

    private function getAvailableAdvertBannersBySlot(): array
    {
        $slots = BannerSlot::whereIn('code', [
            'HOMEPAGE_ADVERT_ONE_COLUMN',
            'HOMEPAGE_ADVERT_TWO_COLUMN_LEFT',
            'HOMEPAGE_ADVERT_TWO_COLUMN_RIGHT',
        ])->get(['id', 'code']);
        $bySlot = [];
        foreach ($slots as $slot) {
            $banners = VendorBanner::where('banner_slot_id', $slot->id)
                ->where('status', 'approved')
                ->orderBy('id')
                ->get(['id', 'title', 'desktop_image', 'mobile_image'])
                ->map(fn ($b) => [
                    'id' => $b->id,
                    'title' => $b->title ?? 'Banner #' . $b->id,
                    'desktop_image' => $b->desktop_image ? asset('storage/' . $b->desktop_image) : null,
                    'mobile_image' => $b->mobile_image ? asset('storage/' . $b->mobile_image) : null,
                ])->values()->all();
            $bySlot[$slot->id] = $banners;
            $bySlot[$slot->code] = $banners;
        }
        return $bySlot;
    }

    public function destroy(HomepageSection $homepageSection)
    {
        if ($homepageSection->image) {
            Storage::disk('public')->delete($homepageSection->image);
        }
        $homepageSection->delete();
        return redirect()->route('admin.homepage-sections.index')->with('success', 'Section deleted.');
    }

    public function searchProducts(Request $request)
    {
        $q = $request->get('q', '');
        $sectionId = $request->get('section_id');
        $page = max(1, (int) $request->get('page', 1));
        $perPage = min(50, max(10, (int) $request->get('per_page', 15)));

        $excludeIds = [];
        if ($sectionId) {
            $excludeIds = HomepageSection::find($sectionId)?->products()->pluck('vendor_products.id')->toArray() ?? [];
        }

        $query = VendorProduct::where('approval_status', 'approved')
            ->whereIn('status', ['active', 'published'])
            ->whereHas('vendor')
            ->when($q !== '', fn ($query) => $query->where(function ($q2) use ($q) {
                $q2->where('name', 'like', '%' . $q . '%')
                    ->orWhere('sku', 'like', '%' . $q . '%');
            }))
            ->when(!empty($excludeIds), fn ($query) => $query->whereNotIn('id', $excludeIds))
            ->orderBy('name');

        $paginator = $query->paginate($perPage, ['*'], 'page', $page);

        $products = $paginator->getCollection()->map(function ($p) {
            $image = $p->getFirstImageUrl();
            if ($image && !str_starts_with($image, 'http') && !str_starts_with($image, '/')) {
                $image = '/storage/' . $image;
            }
            return [
                'id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'price' => (float) $p->price,
                'sale_price' => $p->sale_price ? (float) $p->sale_price : null,
                'image' => $image ?? null,
            ];
        });

        return response()->json([
            'products' => $products,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function addProduct(Request $request, HomepageSection $homepageSection)
    {
        $productId = (int) $request->validate(['product_id' => 'required|exists:vendor_products,id'])['product_id'];
        $maxOrder = $homepageSection->products()->max('homepage_section_products.sort_order') ?? 0;
        if (!$homepageSection->products()->where('vendor_products.id', $productId)->exists()) {
            $homepageSection->products()->attach($productId, ['sort_order' => $maxOrder + 1]);
        }
        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Product added to section.']);
        }
        return back()->with('success', 'Product added to section.');
    }

    public function removeProduct(HomepageSection $homepageSection, VendorProduct $product)
    {
        $homepageSection->products()->detach($product->id);
        return back()->with('success', 'Product removed from section.');
    }

    public function toggleActive(HomepageSection $homepageSection)
    {
        $homepageSection->update(['is_active' => !$homepageSection->is_active]);
        return back()->with('success', $homepageSection->is_active ? 'Section is now visible on homepage.' : 'Section is now hidden.');
    }
}
