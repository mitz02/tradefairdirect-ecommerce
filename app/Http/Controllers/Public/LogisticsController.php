<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Logistics\LogisticsUser;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Schema;

class LogisticsController extends Controller
{
    /**
     * Display the Logistics companies listing page
     */
    public function index(Request $request): Response
    {
        $query = LogisticsUser::query()
            ->where('status', 'approved')
            ->with(['user']);

        // Apply filters
        if ($request->has('search') && $request->search) {
            $query->whereHas('user', function($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->has('coverage') && $request->coverage) {
            $query->where('delivery_coverage', $request->coverage);
        }

        if ($request->has('min_rating') && $request->min_rating) {
            $query->where('average_rating', '>=', $request->min_rating);
        }

        if ($request->has('online_only') && $request->online_only) {
            $query->where('is_online', true);
        }

        if ($request->has('accepting_orders') && $request->accepting_orders) {
            $query->where('accepting_orders', true);
        }

        // Sorting
        $sortBy = $request->get('sort', 'rating_desc');
        switch ($sortBy) {
            case 'rating_desc':
                $query->orderBy('average_rating', 'desc');
                break;
            case 'rating_asc':
                $query->orderBy('average_rating', 'asc');
                break;
            case 'success_rate_desc':
                $query->orderBy('success_rate', 'desc');
                break;
            case 'deliveries_desc':
                $query->orderBy('completed_deliveries', 'desc');
                break;
            case 'newest':
                $query->latest('created_at');
                break;
        }

        // For now, use dummy data
        $logisticsCompanies = $this->getDummyLogisticsCompanies();

        // Apply filters to dummy data
        if ($request->has('search') && $request->search) {
            $logisticsCompanies = $logisticsCompanies->filter(function($company) use ($request) {
                return stripos($company['name'], $request->search) !== false;
            })->values();
        }

        if ($request->has('coverage') && $request->coverage) {
            $logisticsCompanies = $logisticsCompanies->filter(function($company) use ($request) {
                return $company['coverage'] === $request->coverage;
            })->values();
        }

        if ($request->has('min_rating') && $request->min_rating) {
            $logisticsCompanies = $logisticsCompanies->filter(function($company) use ($request) {
                return $company['rating'] >= $request->min_rating;
            })->values();
        }

        if ($request->has('online_only') && $request->online_only) {
            $logisticsCompanies = $logisticsCompanies->filter(function($company) {
                return $company['is_online'] === true;
            })->values();
        }

        // Paginate manually for dummy data
        $perPage = 12;
        $currentPage = $request->get('page', 1);
        $offset = ($currentPage - 1) * $perPage;
        $paginatedData = $logisticsCompanies->slice($offset, $perPage);
        
        $logisticsPaginated = new \Illuminate\Pagination\LengthAwarePaginator(
            $paginatedData,
            $logisticsCompanies->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // Get unique coverage areas for filter
        $coverageAreas = collect([
            ['value' => 'lagos_only', 'label' => 'Lagos Only'],
            ['value' => 'lagos_abuja', 'label' => 'Lagos & Abuja'],
            ['value' => 'south_west', 'label' => 'South West'],
            ['value' => 'south_east', 'label' => 'South East'],
            ['value' => 'north', 'label' => 'North'],
            ['value' => 'nationwide', 'label' => 'Nationwide'],
        ]);

        // Get cart count if user is authenticated
        $cartCount = 0;
        $favoriteCount = 0;
        $compareCount = 0;
        $favoriteIds = [];
        $compareIds = [];

        if (auth()->check()) {
            $cartCount = auth()->user()->buyerCart()->count();
            $favoriteCount = auth()->user()->buyerFavorites()->count();
            $compareCount = auth()->user()->buyerCompares()->count();
            $favoriteIds = auth()->user()->buyerFavorites()->pluck('product_id')->toArray();
            $compareIds = auth()->user()->buyerCompares()->pluck('product_id')->toArray();
        } else {
            $guestCart = json_decode($request->cookie('guest_cart', '[]'), true);
            $cartCount = is_array($guestCart) ? count($guestCart) : 0;
        }

        // Get categories for header
        $categories = \App\Models\ProductCategory::where('is_active', true)
            ->whereNull('parent_id')
            ->with(['children' => function ($query) {
                $query->where('is_active', true)->orderBy('name');
            }])
            ->withCount('products')
            ->orderBy('name')
            ->get()
            ->map(function ($category) {
                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'icon' => $category->icon,
                ];
            });

        // Get jobs preview for header
        $jobsPreview = collect([]);
        try {
            if (Schema::hasTable('vendor_jobs')) {
                $jobsPreview = \App\Models\VendorJob::where('status', 'open')
                    ->where('approval_status', 'approved')
                    ->where(function($q) {
                        $q->where('is_paid', false)
                          ->orWhere(function($subQ) {
                              $subQ->where('is_paid', true)
                                   ->where('payment_status', true);
                          });
                    })
                    ->with(['vendor.user'])
                    ->latest()
                    ->limit(6)
                    ->get()
                    ->map(function ($job) {
                        $vendor = $job->vendor;
                        $storeLogo = null;
                        
                        // Format vendor logo URL
                        if ($vendor && $vendor->store_logo) {
                            $logo = $vendor->store_logo;
                            if (str_starts_with($logo, 'http') || str_starts_with($logo, '/')) {
                                $storeLogo = $logo;
                            } else {
                                $storeLogo = '/storage/' . $logo;
                            }
                        }
                        
                        // Format salary based on salary_type
                        $salaryDisplay = 'Negotiable';
                        $salaryType = $job->salary_type ?? 'negotiable';
                        $currency = $job->salary_currency ?? 'NGN';
                        $currencySymbol = $currency === 'NGN' ? '₦' : ($currency === 'USD' ? '$' : ($currency === 'GBP' ? '£' : ($currency === 'EUR' ? '€' : $currency)));
                        
                        if ($salaryType === 'fixed' && $job->salary_amount) {
                            $salaryDisplay = $currencySymbol . number_format($job->salary_amount, 0);
                        } elseif ($salaryType === 'range') {
                            if ($job->salary_min && $job->salary_max) {
                                if ($job->salary_min == $job->salary_max) {
                                    $salaryDisplay = $currencySymbol . number_format($job->salary_min, 0);
                                } else {
                                    $salaryDisplay = $currencySymbol . number_format($job->salary_min, 0) . ' - ' . $currencySymbol . number_format($job->salary_max, 0);
                                }
                            } elseif ($job->salary_min) {
                                $salaryDisplay = $currencySymbol . number_format($job->salary_min, 0) . '+';
                            } elseif ($job->salary_max) {
                                $salaryDisplay = 'Up to ' . $currencySymbol . number_format($job->salary_max, 0);
                            }
                        }
                        
                        return [
                            'id' => $job->id,
                            'title' => $job->title,
                            'department' => $job->department,
                            'location' => $job->location,
                            'posting_price' => (float) ($job->posting_price ?? 0),
                            'salary_type' => $salaryType,
                            'salary_amount' => $job->salary_amount ? (float) $job->salary_amount : null,
                            'salary_min' => $job->salary_min ? (float) $job->salary_min : null,
                            'salary_max' => $job->salary_max ? (float) $job->salary_max : null,
                            'salary_currency' => $currency,
                            'salary_display' => $salaryDisplay,
                            'vendor' => [
                                'store_name' => $vendor->store_name ?? ($vendor->user->name ?? 'N/A'),
                                'store_logo' => $storeLogo,
                            ],
                        ];
                    });
            }
        } catch (\Exception $e) {
            $jobsPreview = collect([]);
        }

        // Get logistics agents preview for header
        $logisticsAgentsPreview = collect([]);
        try {
            if (Schema::hasTable('logistics_users')) {
                $logisticsAgentsPreview = LogisticsUser::where('status', 'approved')
                    ->with('user')
                    ->orderByDesc('average_rating')
                    ->orderByDesc('success_rate')
                    ->limit(6)
                    ->get()
                    ->map(function ($agent) {
                        return [
                            'id' => $agent->id,
                            'name' => $agent->user->name ?? 'N/A',
                            'delivery_coverage' => $agent->delivery_coverage ?? 'lagos_only',
                            'average_rating' => (float) ($agent->average_rating ?? 0),
                            'success_rate' => (float) ($agent->success_rate ?? 0),
                            'is_online' => (bool) ($agent->is_online ?? false),
                            'accepting_orders' => (bool) ($agent->accepting_orders ?? false),
                        ];
                    });
            }
        } catch (\Exception $e) {
            $logisticsAgentsPreview = collect([]);
        }

        return Inertia::render('public/logistics/Index', [
            'logistics' => $logisticsPaginated,
            'coverageAreas' => $coverageAreas,
            'filters' => $request->only(['search', 'coverage', 'min_rating', 'online_only', 'accepting_orders', 'sort']),
            'cartCount' => $cartCount,
            'favoriteCount' => $favoriteCount,
            'compareCount' => $compareCount,
            'categories' => $categories,
            'jobsPreview' => $jobsPreview,
            'logisticsAgentsPreview' => $logisticsAgentsPreview,
            'favoriteIds' => $favoriteIds,
            'compareIds' => $compareIds,
            'searchType' => 'logistics',
            'searchPlaceholder' => 'Search logistics companies by name...',
            'searchRoute' => '/logistics',
        ]);
    }

    /**
     * Get dummy logistics companies data
     */
    private function getDummyLogisticsCompanies()
    {
        return collect([
            [
                'id' => 1,
                'name' => 'Swift Delivery Services',
                'description' => 'Fast and reliable delivery services across Lagos and Abuja. Specializing in same-day delivery.',
                'coverage' => 'lagos_abuja',
                'rating' => 4.8,
                'total_deliveries' => 1250,
                'success_rate' => 98.5,
                'is_online' => true,
                'accepting_orders' => true,
                'phone' => '+234 801 234 5678',
                'email' => 'info@swiftdelivery.ng',
                'vehicles' => ['Bike', 'Van', 'Truck'],
            ],
            [
                'id' => 2,
                'name' => 'Express Logistics NG',
                'description' => 'Nationwide delivery services with focus on e-commerce and business logistics.',
                'coverage' => 'nationwide',
                'rating' => 4.6,
                'total_deliveries' => 3200,
                'success_rate' => 97.2,
                'is_online' => true,
                'accepting_orders' => true,
                'phone' => '+234 802 345 6789',
                'email' => 'contact@expresslogistics.ng',
                'vehicles' => ['Bike', 'Van', 'Truck', 'Boat'],
            ],
            [
                'id' => 3,
                'name' => 'Quick Move Transport',
                'description' => 'Reliable courier services in South West region. Best for bulk deliveries.',
                'coverage' => 'south_west',
                'rating' => 4.7,
                'total_deliveries' => 890,
                'success_rate' => 96.8,
                'is_online' => false,
                'accepting_orders' => true,
                'phone' => '+234 803 456 7890',
                'email' => 'info@quickmove.ng',
                'vehicles' => ['Van', 'Truck'],
            ],
            [
                'id' => 4,
                'name' => 'Metro Courier Services',
                'description' => 'Specialized in Lagos metro area. Fast bike delivery for small packages.',
                'coverage' => 'lagos_only',
                'rating' => 4.9,
                'total_deliveries' => 2100,
                'success_rate' => 99.1,
                'is_online' => true,
                'accepting_orders' => true,
                'phone' => '+234 804 567 8901',
                'email' => 'delivery@metrocourier.ng',
                'vehicles' => ['Bike', 'Van'],
            ],
            [
                'id' => 5,
                'name' => 'Cross-Country Logistics',
                'description' => 'Long-distance delivery services connecting all major cities in Nigeria.',
                'coverage' => 'nationwide',
                'rating' => 4.5,
                'total_deliveries' => 4500,
                'success_rate' => 95.5,
                'is_online' => true,
                'accepting_orders' => true,
                'phone' => '+234 805 678 9012',
                'email' => 'info@crosscountry.ng',
                'vehicles' => ['Truck', 'Van'],
            ],
            [
                'id' => 6,
                'name' => 'East Side Delivery',
                'description' => 'Trusted delivery partner in South East region. Fast and secure.',
                'coverage' => 'south_east',
                'rating' => 4.7,
                'total_deliveries' => 1450,
                'success_rate' => 97.8,
                'is_online' => true,
                'accepting_orders' => false,
                'phone' => '+234 806 789 0123',
                'email' => 'contact@eastside.ng',
                'vehicles' => ['Bike', 'Van'],
            ],
            [
                'id' => 7,
                'name' => 'Northern Express',
                'description' => 'Covering all northern states with reliable and timely deliveries.',
                'coverage' => 'north',
                'rating' => 4.4,
                'total_deliveries' => 1800,
                'success_rate' => 96.2,
                'is_online' => true,
                'accepting_orders' => true,
                'phone' => '+234 807 890 1234',
                'email' => 'info@northernexpress.ng',
                'vehicles' => ['Van', 'Truck'],
            ],
            [
                'id' => 8,
                'name' => 'Prime Delivery Co.',
                'description' => 'Premium delivery services with insurance coverage. Best for valuable items.',
                'coverage' => 'lagos_abuja',
                'rating' => 4.9,
                'total_deliveries' => 950,
                'success_rate' => 99.5,
                'is_online' => true,
                'accepting_orders' => true,
                'phone' => '+234 808 901 2345',
                'email' => 'support@primedelivery.ng',
                'vehicles' => ['Van', 'Truck'],
            ],
            [
                'id' => 9,
                'name' => 'City Riders Logistics',
                'description' => 'Urban delivery specialists. Fast bike couriers for city center deliveries.',
                'coverage' => 'lagos_only',
                'rating' => 4.6,
                'total_deliveries' => 3200,
                'success_rate' => 97.5,
                'is_online' => true,
                'accepting_orders' => true,
                'phone' => '+234 809 012 3456',
                'email' => 'rides@cityriders.ng',
                'vehicles' => ['Bike'],
            ],
            [
                'id' => 10,
                'name' => 'National Shipping Co.',
                'description' => 'Comprehensive logistics solutions for businesses. Warehousing and distribution.',
                'coverage' => 'nationwide',
                'rating' => 4.5,
                'total_deliveries' => 5600,
                'success_rate' => 95.8,
                'is_online' => true,
                'accepting_orders' => true,
                'phone' => '+234 810 123 4567',
                'email' => 'business@nationalshipping.ng',
                'vehicles' => ['Van', 'Truck', 'Container'],
            ],
            [
                'id' => 11,
                'name' => 'Fast Track Couriers',
                'description' => 'Same-day delivery guaranteed in Lagos. Emergency delivery services available.',
                'coverage' => 'lagos_only',
                'rating' => 4.8,
                'total_deliveries' => 2800,
                'success_rate' => 98.9,
                'is_online' => true,
                'accepting_orders' => true,
                'phone' => '+234 811 234 5678',
                'email' => 'info@fasttrack.ng',
                'vehicles' => ['Bike', 'Van'],
            ],
            [
                'id' => 12,
                'name' => 'Green Logistics',
                'description' => 'Eco-friendly delivery services. Carbon-neutral shipping options available.',
                'coverage' => 'lagos_abuja',
                'rating' => 4.7,
                'total_deliveries' => 1200,
                'success_rate' => 97.0,
                'is_online' => true,
                'accepting_orders' => true,
                'phone' => '+234 812 345 6789',
                'email' => 'hello@greenlogistics.ng',
                'vehicles' => ['Bike', 'Electric Van'],
            ],
        ]);
    }
}

