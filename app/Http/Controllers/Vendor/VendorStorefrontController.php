<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\BannerSlot;
use App\Models\Vendor;
use App\Models\VendorBanner;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class VendorStorefrontController extends Controller
{
    public function index(): Response
{
    $user = auth()->user();
    $vendor = $user->vendor;

    if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
    }

    // Parse theme_settings if it's a JSON string
    $themeSettings = $vendor->theme_settings;
    if (is_string($themeSettings)) {
        $themeSettings = json_decode($themeSettings, true);
    }

    // Get ALL vendor products for product selection (not filtered by status/approval)
    // This allows vendors to select any of their products for sections, regardless of status
    $vendorProducts = $vendor->products()
        ->select('id', 'name', 'slug', 'price', 'sale_price', 'sku', 'images', 'status', 'approval_status')
        ->orderBy('name')
        ->get()
        ->map(function ($product) {
            // Handle images - images is cast as array in model, but handle edge cases
            $images = $product->images;
            if (is_string($images)) {
                $decoded = json_decode($images, true);
                $images = $decoded ?: [];
            }
            if (!is_array($images)) {
                $images = [];
            }
            
            $imageUrl = 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=400&h=400&fit=crop';
            if (!empty($images)) {
                $firstImage = is_array($images[0]) ? ($images[0]['url'] ?? $images[0]) : $images[0];
                if (is_string($firstImage)) {
                    $imageUrl = str_starts_with($firstImage, 'http') || str_starts_with($firstImage, '/') 
                        ? $firstImage 
                        : '/storage/' . $firstImage;
                }
            }
            
            return [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug ?? null,
                'price' => (float) $product->price,
                'sale_price' => $product->sale_price ? (float) $product->sale_price : null,
                'sku' => $product->sku,
                'image' => $imageUrl,
                'status' => $product->status,
                'approval_status' => $product->approval_status,
            ];
        })
        ->values(); // Ensure sequential array keys

    $allowedDesigns = ['eco_fresh', 'featured_hero', 'motif'];
    $storeDesign = in_array($vendor->store_design, $allowedDesigns, true) ? $vendor->store_design : 'eco_fresh';

    // Motif: default to 3 Hot Deal product cards from vendor's first 3 products when none set
    $motifHeroBanners = [];
    $motifHeroActiveBannerId = null;
    if ($storeDesign === 'motif') {
        $themeSettings = is_array($themeSettings) ? $themeSettings : [];
        $hotDeals = $themeSettings['hot_deals'] ?? null;
        if (empty($hotDeals) || !is_array($hotDeals)) {
            $firstThree = $vendorProducts->take(3);
            $themeSettings['hot_deals'] = $firstThree->map(function ($p) {
                return [
                    'product_id' => $p['id'],
                    'title' => '',
                    'button_text' => 'Shop Now',
                    'bg_color' => '#EF4444',
                ];
            })->values()->toArray();
        }
        $motifHeroActiveBannerId = $themeSettings['motif_hero_active_banner_id'] ?? null;
        $motifSlot = BannerSlot::where('code', 'MOTIF_HERO')->first();
        if ($motifSlot) {
            $motifHeroBanners = VendorBanner::where('vendor_id', $vendor->id)
                ->where('banner_slot_id', $motifSlot->id)
                ->orderByDesc('created_at')
                ->get()
                ->map(function ($b) {
                    $settings = $b->settings ?? [];
                    $config = $settings['banner_config'] ?? $settings;
                    return [
                        'id' => $b->id,
                        'title' => $b->title,
                        'created_at' => $b->created_at?->toIso8601String(),
                        'settings' => $settings,
                        'banner_config' => $config,
                    ];
                })
                ->values()
                ->all();
        }
    }

    return Inertia::render('vendor/storefront/Index', [
            'vendor' => [
                'id' => $vendor->id,
                'store_name' => $vendor->store_name,
                'store_slug' => $vendor->store_slug,
                'store_description' => $vendor->store_description,
                'store_logo' => $vendor->store_logo ? '/storage/' . $vendor->store_logo : null,
                'store_design' => $storeDesign,
                'accent_color' => $vendor->accent_color ?? '#F68B1E',
                'banner' => $vendor->banner ? '/storage/' . $vendor->banner : null,
                'theme_settings' => $themeSettings,
            ],
            'designOptions' => [
                [
                    'value' => 'eco_fresh',
                    'label' => 'Eco Fresh',
                    'description' => 'Fresh organic theme with colorful categories and promotional banners',
                ],
                [
                    'value' => 'featured_hero',
                    'label' => 'Featured Hero',
                    'description' => 'Highlight featured products with large hero banner',
                ],
                [
                    'value' => 'motif',
                    'label' => 'Motif',
                    'description' => 'Modern design with pink accents, decorative patterns, and vibrant hero banner',
                ],
            ],
            'accentColorPalette' => [
                '#F68B1E', // Orange (default)
                '#2563EB', // Blue
                '#10B981', // Green
                '#8B5CF6', // Purple
                '#EF4444', // Red
                '#F59E0B', // Amber
                '#06B6D4', // Cyan
                '#EC4899', // Pink
            ],
            'vendorProducts' => $vendorProducts,
            'motifHeroBanners' => $motifHeroBanners,
            'motifHeroActiveBannerId' => $motifHeroActiveBannerId,
        ]);
    }

    public function update(Request $request)
    {
        $user = auth()->user();
        $vendor = $user->vendor;

        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }

        $validated = $request->validate([
            'store_name' => 'required|string|max:255',
            'store_slug' => 'nullable|string|max:255|unique:vendors,store_slug,' . $vendor->id,
            'store_description' => 'nullable|string|max:1000',
            'store_logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'store_design' => 'required|in:eco_fresh,featured_hero,motif',
            'accent_color' => 'required|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'banner' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
            'theme_settings' => 'nullable|array',
        ]);
        
        // Handle logo upload
        if ($request->hasFile('store_logo')) {
            if ($vendor->store_logo && Storage::disk('public')->exists($vendor->store_logo)) {
                Storage::disk('public')->delete($vendor->store_logo);
            }
            $logoPath = $request->file('store_logo')->store('vendors/logos', 'public');
            $validated['store_logo'] = $logoPath;
        } else {
            unset($validated['store_logo']);
    }

        // Handle banner upload
        if ($request->hasFile('banner')) {
            if ($vendor->banner && Storage::disk('public')->exists($vendor->banner)) {
                Storage::disk('public')->delete($vendor->banner);
        }
            $bannerPath = $request->file('banner')->store('vendors/banners', 'public');
            $validated['banner'] = $bannerPath;
        } else {
            unset($validated['banner']);
        }

        // Generate slug if not provided
        if (empty($validated['store_slug']) && !empty($validated['store_name'])) {
            $validated['store_slug'] = Str::slug($validated['store_name']);
            
            // Ensure uniqueness
            $baseSlug = $validated['store_slug'];
            $counter = 1;
            while (Vendor::where('store_slug', $validated['store_slug'])->where('id', '!=', $vendor->id)->exists()) {
                $validated['store_slug'] = $baseSlug . '-' . $counter;
                $counter++;
            }
        }

        // Handle theme settings
        if ($request->has('theme_settings')) {
            $themeSettings = $request->input('theme_settings');
            
            // If it's a string, decode it
            if (is_string($themeSettings)) {
                $themeSettings = json_decode($themeSettings, true);
            }
            
            if (is_array($themeSettings)) {
                $existingSettings = $vendor->theme_settings 
                    ? (is_string($vendor->theme_settings) ? json_decode($vendor->theme_settings, true) : $vendor->theme_settings) 
                    : [];
                
                // Handle hero image
                if ($request->hasFile('hero_image')) {
                    $heroImage = $request->file('hero_image');
                    if (isset($existingSettings['hero']['image']) && is_string($existingSettings['hero']['image'])) {
                        Storage::disk('public')->delete($existingSettings['hero']['image']);
                    }
                    $heroPath = $heroImage->store('vendors/theme-images', 'public');
                    $themeSettings['hero']['image'] = $heroPath;
                } elseif (isset($existingSettings['hero']['image'])) {
                    // Keep existing image if no new one uploaded
                    $themeSettings['hero']['image'] = $existingSettings['hero']['image'];
                }

                // Handle promotional banner images (Featured Hero theme)
                if (isset($themeSettings['promotional_banners']) && is_array($themeSettings['promotional_banners'])) {
                    foreach ($themeSettings['promotional_banners'] as $index => &$banner) {
                        $fileKey = "promo_banner_{$index}";
                        if ($request->hasFile($fileKey)) {
                            $bannerImage = $request->file($fileKey);
                            if (isset($existingSettings['promotional_banners'][$index]['image']) && is_string($existingSettings['promotional_banners'][$index]['image'])) {
                                Storage::disk('public')->delete($existingSettings['promotional_banners'][$index]['image']);
                            }
                            $bannerPath = $bannerImage->store('vendors/theme-images', 'public');
                            $banner['image'] = $bannerPath;
                        } elseif (isset($existingSettings['promotional_banners'][$index]['image'])) {
                            // Keep existing image if no new one uploaded
                            $banner['image'] = $existingSettings['promotional_banners'][$index]['image'];
                        }
                    }
                }

                // Handle Eco Fresh theme images (only if theme is eco_fresh)
                if ($vendor->store_design === 'eco_fresh' || $request->input('store_design') === 'eco_fresh') {
                    if (isset($themeSettings['hero']) && $request->hasFile('eco_hero_image')) {
                        $heroImage = $request->file('eco_hero_image');
                        if (isset($existingSettings['hero']['image']) && is_string($existingSettings['hero']['image'])) {
                            Storage::disk('public')->delete($existingSettings['hero']['image']);
                        }
                        $heroPath = $heroImage->store('vendors/theme-images', 'public');
                        $themeSettings['hero']['image'] = $heroPath;
                    } elseif (isset($themeSettings['hero']['image']) && !is_string($themeSettings['hero']['image']) && isset($existingSettings['hero']['image'])) {
                        $themeSettings['hero']['image'] = $existingSettings['hero']['image'];
                    }

                    if (isset($themeSettings['hero']) && $request->hasFile('eco_small_image')) {
                        $smallImage = $request->file('eco_small_image');
                        if (isset($existingSettings['hero']['small_image']) && is_string($existingSettings['hero']['small_image'])) {
                            Storage::disk('public')->delete($existingSettings['hero']['small_image']);
                        }
                        $smallPath = $smallImage->store('vendors/theme-images', 'public');
                        $themeSettings['hero']['small_image'] = $smallPath;
                    } elseif (isset($themeSettings['hero']['small_image']) && !is_string($themeSettings['hero']['small_image']) && isset($existingSettings['hero']['small_image'])) {
                        $themeSettings['hero']['small_image'] = $existingSettings['hero']['small_image'];
                    }

                    // Handle Eco Fresh category images
                    if (isset($themeSettings['featured_categories']['categories']) && is_array($themeSettings['featured_categories']['categories'])) {
                        foreach ($themeSettings['featured_categories']['categories'] as $index => &$category) {
                            $fileKey = "eco_category_{$index}";
                            if ($request->hasFile($fileKey)) {
                                $categoryImage = $request->file($fileKey);
                                if (isset($existingSettings['featured_categories']['categories'][$index]['image']) && is_string($existingSettings['featured_categories']['categories'][$index]['image'])) {
                                    Storage::disk('public')->delete($existingSettings['featured_categories']['categories'][$index]['image']);
                                }
                                $categoryPath = $categoryImage->store('vendors/theme-images', 'public');
                                $category['image'] = $categoryPath;
                            } elseif (isset($category['image']) && !is_string($category['image']) && isset($existingSettings['featured_categories']['categories'][$index]['image'])) {
                                $category['image'] = $existingSettings['featured_categories']['categories'][$index]['image'];
                            }
                        }
                    }

                    // Handle Eco Fresh promotional banner images
                    if (isset($themeSettings['promotional_banners']) && is_array($themeSettings['promotional_banners'])) {
                        foreach ($themeSettings['promotional_banners'] as $index => &$banner) {
                            $fileKey = "eco_promo_banner_{$index}";
                            if ($request->hasFile($fileKey)) {
                                $bannerImage = $request->file($fileKey);
                                if (isset($existingSettings['promotional_banners'][$index]['image']) && is_string($existingSettings['promotional_banners'][$index]['image'])) {
                                    Storage::disk('public')->delete($existingSettings['promotional_banners'][$index]['image']);
                                }
                                $bannerPath = $bannerImage->store('vendors/theme-images', 'public');
                                $banner['image'] = $bannerPath;
                            } elseif (isset($banner['image']) && !is_string($banner['image']) && isset($existingSettings['promotional_banners'][$index]['image'])) {
                                $banner['image'] = $existingSettings['promotional_banners'][$index]['image'];
                            }
                        }
                    }

                    // Handle Eco Fresh mid banner image
                    if (isset($themeSettings['promotional_banner_mid']) && $request->hasFile('eco_mid_banner_image')) {
                        $midBannerImage = $request->file('eco_mid_banner_image');
                        if (isset($existingSettings['promotional_banner_mid']['image']) && is_string($existingSettings['promotional_banner_mid']['image'])) {
                            Storage::disk('public')->delete($existingSettings['promotional_banner_mid']['image']);
                        }
                        $midBannerPath = $midBannerImage->store('vendors/theme-images', 'public');
                        $themeSettings['promotional_banner_mid']['image'] = $midBannerPath;
                    } elseif (isset($themeSettings['promotional_banner_mid']['image']) && !is_string($themeSettings['promotional_banner_mid']['image']) && isset($existingSettings['promotional_banner_mid']['image'])) {
                        $themeSettings['promotional_banner_mid']['image'] = $existingSettings['promotional_banner_mid']['image'];
                    }

                    // Handle Eco Fresh trending banner image
                    if (isset($themeSettings['trending_section']['promotional_banner']) && $request->hasFile('eco_trending_banner_image')) {
                        $trendingBannerImage = $request->file('eco_trending_banner_image');
                        if (isset($existingSettings['trending_section']['promotional_banner']['image']) && is_string($existingSettings['trending_section']['promotional_banner']['image'])) {
                            Storage::disk('public')->delete($existingSettings['trending_section']['promotional_banner']['image']);
                        }
                        $trendingBannerPath = $trendingBannerImage->store('vendors/theme-images', 'public');
                        $themeSettings['trending_section']['promotional_banner']['image'] = $trendingBannerPath;
                    } elseif (isset($themeSettings['trending_section']['promotional_banner']['image']) && !is_string($themeSettings['trending_section']['promotional_banner']['image']) && isset($existingSettings['trending_section']['promotional_banner']['image'])) {
                        $themeSettings['trending_section']['promotional_banner']['image'] = $existingSettings['trending_section']['promotional_banner']['image'];
                    }
                }

                // Handle Motif theme hero slider images (desktop + mobile per slide)
                if ($vendor->store_design === 'motif' || $request->input('store_design') === 'motif') {
                    if (isset($themeSettings['hero_slides']) && is_array($themeSettings['hero_slides'])) {
                        foreach ($themeSettings['hero_slides'] as $index => &$slide) {
                            $desktopKey = "motif_hero_slide_{$index}";
                            $mobileKey = "motif_hero_slide_mobile_{$index}";
                            if ($request->hasFile($desktopKey)) {
                                $file = $request->file($desktopKey);
                                if (isset($existingSettings['hero_slides'][$index]['image']) && is_string($existingSettings['hero_slides'][$index]['image'])) {
                                    Storage::disk('public')->delete($existingSettings['hero_slides'][$index]['image']);
                                }
                                $slide['image'] = $file->store('vendors/theme-images', 'public');
                            } elseif (isset($existingSettings['hero_slides'][$index]['image'])) {
                                $slide['image'] = $existingSettings['hero_slides'][$index]['image'];
                            }
                            if ($request->hasFile($mobileKey)) {
                                $file = $request->file($mobileKey);
                                if (isset($existingSettings['hero_slides'][$index]['image_mobile']) && is_string($existingSettings['hero_slides'][$index]['image_mobile'])) {
                                    Storage::disk('public')->delete($existingSettings['hero_slides'][$index]['image_mobile']);
                                }
                                $slide['image_mobile'] = $file->store('vendors/theme-images', 'public');
                            } elseif (isset($existingSettings['hero_slides'][$index]['image_mobile'])) {
                                $slide['image_mobile'] = $existingSettings['hero_slides'][$index]['image_mobile'];
                            }
                        }
                    }
                    // Handle Motif hot_deals images
                    if (isset($themeSettings['hot_deals']) && is_array($themeSettings['hot_deals'])) {
                        foreach ($themeSettings['hot_deals'] as $index => &$deal) {
                            $fileKey = "motif_hot_deal_{$index}";
                            if ($request->hasFile($fileKey)) {
                                $file = $request->file($fileKey);
                                if (isset($existingSettings['hot_deals'][$index]['image']) && is_string($existingSettings['hot_deals'][$index]['image'])) {
                                    Storage::disk('public')->delete($existingSettings['hot_deals'][$index]['image']);
                                }
                                $deal['image'] = $file->store('vendors/theme-images', 'public');
                            } elseif (isset($existingSettings['hot_deals'][$index]['image'])) {
                                $deal['image'] = $existingSettings['hot_deals'][$index]['image'];
                            }
                        }
                    }
                }

                $validated['theme_settings'] = json_encode($themeSettings);
            }
        }
        
        $vendor->update($validated);
        
        return redirect()->route('vendor.storefront.index')
            ->with('success', 'Storefront settings updated successfully!');
    }
}
