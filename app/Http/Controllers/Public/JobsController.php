<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\SponsoredProduct;
use App\Models\VendorJob;
use App\Models\VendorProduct;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Schema;

class JobsController extends Controller
{
    /**
     * Display the Jobs listing page
     */
    public function index(Request $request): Response
    {
        // Get real jobs from database - only approved and open jobs
        $query = VendorJob::where('status', 'open')
            ->where('approval_status', 'approved')
            ->where(function($q) {
                $q->where('is_paid', false) // Jobs that don't require payment
                  ->orWhere(function($subQ) {
                      $subQ->where('is_paid', true)
                           ->where('payment_status', true); // Jobs that require payment and have been paid
                  });
            })
            ->with(['vendor.user'])
            ->latest();
        
        // Apply search filter
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('department', 'like', "%{$search}%")
                  ->orWhereHas('vendor', function($vendorQuery) use ($search) {
                      $vendorQuery->where('store_name', 'like', "%{$search}%")
                                  ->orWhereHas('user', function($userQuery) use ($search) {
                                      $userQuery->where('name', 'like', "%{$search}%");
                                  });
                  });
            });
        }
        
        // Apply department filter
        if ($request->has('department') && $request->department) {
            $query->where('department', 'like', "%{$request->department}%");
        }
        
        // Apply vendor filter
        if ($request->has('vendor_id') && $request->vendor_id) {
            $query->where('vendor_id', $request->vendor_id);
        }
        
        // Apply salary filters with currency consideration
        if ($request->has('min_salary') && $request->min_salary) {
            $minSalary = (float) $request->min_salary;
            $filterCurrency = $request->get('salary_currency', 'NGN');
            
            // Filter by jobs that match the currency OR have no currency specified (assume NGN)
            $query->where(function($q) use ($minSalary, $filterCurrency) {
                $q->where(function($subQ) use ($minSalary, $filterCurrency) {
                    // Match currency and salary range
                    $subQ->where('salary_currency', $filterCurrency)
                         ->where(function($salaryQ) use ($minSalary) {
                             $salaryQ->whereNull('salary_max')
                                    ->orWhere('salary_max', '>=', $minSalary);
                         });
                })->orWhere(function($subQ) use ($minSalary) {
                    // No currency specified, assume NGN
                    $subQ->whereNull('salary_currency')
                         ->where(function($salaryQ) use ($minSalary) {
                             $salaryQ->whereNull('salary_max')
                                    ->orWhere('salary_max', '>=', $minSalary);
                         });
                });
            });
        }
        
        if ($request->has('max_salary') && $request->max_salary) {
            $maxSalary = (float) $request->max_salary;
            $filterCurrency = $request->get('salary_currency', 'NGN');
            
            // Filter by jobs that match the currency OR have no currency specified (assume NGN)
            $query->where(function($q) use ($maxSalary, $filterCurrency) {
                $q->where(function($subQ) use ($maxSalary, $filterCurrency) {
                    // Match currency and salary range
                    $subQ->where('salary_currency', $filterCurrency)
                         ->where(function($salaryQ) use ($maxSalary) {
                             $salaryQ->whereNull('salary_min')
                                    ->orWhere('salary_min', '<=', $maxSalary);
                         });
                })->orWhere(function($subQ) use ($maxSalary) {
                    // No currency specified, assume NGN
                    $subQ->whereNull('salary_currency')
                         ->where(function($salaryQ) use ($maxSalary) {
                             $salaryQ->whereNull('salary_min')
                                    ->orWhere('salary_min', '<=', $maxSalary);
                         });
                });
            });
        }
        
        // Apply sorting
        $sortBy = $request->get('sort', 'newest');
        switch ($sortBy) {
            case 'oldest':
                $query->oldest();
                break;
            case 'applicants_desc':
                $query->withCount('applications')->orderBy('applications_count', 'desc');
                break;
            case 'applicants_asc':
                $query->withCount('applications')->orderBy('applications_count', 'asc');
                break;
            default: // newest
                $query->latest();
        }
        
        $jobs = $query->withCount('applications')->paginate(15);
        
        // Format jobs for frontend
        $formattedJobs = $jobs->getCollection()->map(function ($job) {
            $currency = $job->salary_currency ?? 'NGN';
            $salaryFormatted = 'Negotiable';
            $symbol = $currency === 'NGN' ? '₦' : ($currency === 'USD' ? '$' : ($currency === 'GBP' ? '£' : ($currency === 'EUR' ? '€' : $currency)));
            
            // Fixed salary
            if ($job->salary_type === 'fixed' && $job->salary_amount) {
                $salaryFormatted = $symbol . number_format($job->salary_amount, 0);
            }
            // Salary range
            elseif ($job->salary_type === 'range') {
                if ($job->salary_min && $job->salary_max) {
                    $salaryFormatted = $symbol . number_format($job->salary_min, 0) . ' - ' . $symbol . number_format($job->salary_max, 0);
                } elseif ($job->salary_min) {
                    $salaryFormatted = $symbol . number_format($job->salary_min, 0) . '+';
                } elseif ($job->salary_max) {
                    $salaryFormatted = 'Up to ' . $symbol . number_format($job->salary_max, 0);
                }
            }
            // Legacy support (for jobs without salary_type)
            elseif ($job->salary_min && $job->salary_max) {
                $salaryFormatted = $symbol . number_format($job->salary_min, 0) . ' - ' . $symbol . number_format($job->salary_max, 0);
            } elseif ($job->salary_min) {
                $salaryFormatted = $symbol . number_format($job->salary_min, 0) . '+';
            } elseif ($job->salary_max) {
                $salaryFormatted = 'Up to ' . $symbol . number_format($job->salary_max, 0);
            }
            
            // Format vendor logo
            $logo = null;
            if ($job->vendor && $job->vendor->store_logo) {
                $logoPath = $job->vendor->store_logo;
                if (!str_starts_with($logoPath, 'http') && !str_starts_with($logoPath, '/')) {
                    $logo = '/storage/' . $logoPath;
                } else {
                    $logo = $logoPath;
                }
            }
            
            return [
                'id' => $job->id,
                'title' => $job->title,
                'department' => $job->department ?? 'General',
                'company' => $job->vendor->store_name ?? ($job->vendor->user->name ?? 'N/A'),
                'company_initial' => strtoupper(substr($job->vendor->store_name ?? ($job->vendor->user->name ?? 'N'), 0, 1)),
                'vendor_logo' => $logo,
                'description' => $job->description,
                'applicants_count' => $job->applications_count ?? 0,
                'created_at' => $job->created_at->format('Y-m-d'),
                'location' => $job->location ?? 'Not specified',
                'type' => $job->type ?? 'Full-time',
                'salary' => $salaryFormatted,
                'salary_type' => $job->salary_type ?? 'negotiable',
                'salary_amount' => $job->salary_amount ?? null,
                'salary_min' => $job->salary_min ?? null,
                'salary_max' => $job->salary_max ?? null,
                'salary_currency' => $currency,
            ];
        });
        
        // Replace collection with formatted data
        $jobs->setCollection($formattedJobs);

        // Get unique departments from actual approved jobs
        $departments = VendorJob::where('approval_status', 'approved')
            ->where('status', 'open')
            ->whereNotNull('department')
            ->distinct()
            ->pluck('department')
            ->filter()
            ->sort()
            ->values();

        // Get vendors from actual approved jobs
        $vendors = VendorJob::where('approval_status', 'approved')
            ->where('status', 'open')
            ->with('vendor.user')
            ->get()
            ->map(function ($job) {
                return [
                    'id' => $job->vendor_id,
                    'name' => $job->vendor->store_name ?? ($job->vendor->user->name ?? 'N/A'),
                ];
            })
            ->unique('id')
            ->values();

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

        // Sponsored products (active, approved) for jobs page – same structure as homepage
        $sponsoredProducts = collect([]);
        try {
            $sponsoredRecords = SponsoredProduct::currentlyActive()
                ->orderBy('position')
                ->orderBy('created_at', 'desc')
                ->with(['product.vendor'])
                ->limit(12)
                ->get();
            foreach ($sponsoredRecords as $sp) {
                $product = $sp->product;
                if (!$product || $product->approval_status !== 'approved' || !in_array($product->status, ['active', 'published'])) {
                    continue;
                }
                $firstImage = $product->getFirstImageUrl();
                if ($firstImage && !str_starts_with($firstImage, 'http') && !str_starts_with($firstImage, '/')) {
                    $firstImage = '/storage/' . $firstImage;
                }
                $price = (float) ($product->sale_price ?? $product->price ?? 0);
                $priceDisplay = '₦' . number_format($price, 0);
                $sponsoredProducts->push([
                    'id' => $product->id,
                    'sponsored_id' => $sp->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'price_display' => $priceDisplay,
                    'price_min' => $price,
                    'price_max' => $price,
                    'image' => $firstImage ?: '/placeholder-product.jpg',
                    'images' => $product->images ?? [],
                    'vendor' => [
                        'id' => $product->vendor->id ?? null,
                        'store_name' => $product->vendor->store_name ?? 'N/A',
                    ],
                    'is_sponsored' => true,
                ]);
            }
        } catch (\Throwable $e) {
            $sponsoredProducts = collect([]);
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
                $jobsPreview = VendorJob::where('status', 'open')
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
                $logisticsAgentsPreview = \App\Models\Logistics\LogisticsUser::where('status', 'approved')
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

        return Inertia::render('public/jobs/Index', [
            'jobs' => $jobs,
            'departments' => $departments,
            'vendors' => $vendors,
            'filters' => $request->only(['search', 'department', 'vendor_id', 'min_salary', 'max_salary', 'sort']),
            'cartCount' => $cartCount,
            'favoriteCount' => $favoriteCount,
            'compareCount' => $compareCount,
            'categories' => $categories,
            'jobsPreview' => $jobsPreview,
            'logisticsAgentsPreview' => $logisticsAgentsPreview,
            'favoriteIds' => $favoriteIds,
            'compareIds' => $compareIds,
            'searchType' => 'jobs',
            'searchPlaceholder' => 'Search jobs by title, department, or company...',
            'searchRoute' => '/jobs',
            'sponsoredProducts' => $sponsoredProducts,
        ]);
    }

    /**
     * Display the specified job (public access)
     */
    public function show(Request $request, $jobId): Response
    {
        $job = VendorJob::with(['vendor.user'])
            ->withCount('applications')
            ->findOrFail($jobId);

        // Check if job is approved and open
        if ($job->approval_status !== 'approved' || $job->status !== 'open') {
            abort(404, 'Job not found or no longer available.');
        }

        // Check if user has already applied (if authenticated as buyer)
        $hasApplied = false;
        $existingApplication = null;
        $buyerFiles = collect([]);
        
        // Only check buyer-specific data if user is authenticated AND is a buyer/customer
        if (auth()->check()) {
            $user = auth()->user();
            // Check if user is a buyer/customer (not vendor or admin)
            if (in_array($user->role, ['buyer', 'customer'])) {
                $buyer = $user;
                $existingApplication = \App\Models\Buyer\BuyerJobApplication::where('buyer_id', $buyer->id)
                    ->where('job_id', $jobId)
                    ->first();
                $hasApplied = $existingApplication !== null;

                // Get buyer's uploaded files
                $buyerFiles = \App\Models\Buyer\BuyerFile::where('buyer_id', $buyer->id)
                    ->where('is_active', true)
                    ->latest()
                    ->get();
                
                // If no files exist, check if there's an is_active column, if not, just get all files
                if ($buyerFiles->isEmpty()) {
                    $buyerFiles = \App\Models\Buyer\BuyerFile::where('buyer_id', $buyer->id)
                        ->latest()
                        ->get();
                }
            }
        }

        // Get cart count and categories for MainLayout
        $cartCount = 0;
        $favoriteCount = 0;
        $compareCount = 0;
        $favoriteIds = [];
        $compareIds = [];

        if (auth()->check()) {
            $user = auth()->user();
            // Only get buyer-specific data if user is a buyer/customer
            if (in_array($user->role, ['buyer', 'customer'])) {
                $cartCount = $user->buyerCart()->count();
                $favoriteCount = $user->buyerFavorites()->count();
                $compareCount = $user->buyerCompares()->count();
                $favoriteIds = $user->buyerFavorites()->pluck('product_id')->toArray();
                $compareIds = $user->buyerCompares()->pluck('product_id')->toArray();
            } else {
                // For non-buyer authenticated users (vendors, admins), use guest cart
                $guestCart = json_decode($request->cookie('guest_cart', '[]'), true);
                $cartCount = is_array($guestCart) ? count($guestCart) : 0;
            }
        } else {
            // Unauthenticated users - use guest cart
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
        $jobsPreview = VendorJob::where('status', 'open')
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

        // Get logistics agents preview for header
        $logisticsAgentsPreview = collect([]);
        try {
            if (Schema::hasTable('logistics_users')) {
                $logisticsAgentsPreview = \App\Models\Logistics\LogisticsUser::where('status', 'approved')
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

        // Format vendor logo
        $logo = null;
        if ($job->vendor && $job->vendor->store_logo) {
            $logoPath = $job->vendor->store_logo;
            if (!str_starts_with($logoPath, 'http') && !str_starts_with($logoPath, '/')) {
                $logo = '/storage/' . $logoPath;
            } else {
                $logo = $logoPath;
            }
        }
        
        $storeName = $job->vendor->store_name ?? ($job->vendor->user->name ?? 'N/A');
        $companyInitial = strtoupper(substr($storeName, 0, 1));
        
        return Inertia::render('buyer/jobs/Show', [
            'job' => [
                'id' => $job->id,
                'title' => $job->title,
                'department' => $job->department,
                'description' => $job->description,
                'requirements' => $job->requirements,
                'location' => $job->location,
                'type' => $job->type,
                'salary_type' => $job->salary_type ?? 'negotiable',
                'salary_amount' => $job->salary_amount,
                'salary_min' => $job->salary_min,
                'salary_max' => $job->salary_max,
                'salary_currency' => $job->salary_currency ?? 'NGN',
                'created_at' => $job->created_at->format('M d, Y'),
                'applicants_count' => $job->applications_count ?? 0,
                'required_file_types' => $job->required_file_types ?? [],
                'vendor' => [
                    'id' => $job->vendor->id ?? null,
                    'store_name' => $storeName,
                    'store_logo' => $logo,
                    'company_initial' => $companyInitial,
                    'user' => [
                        'name' => $job->vendor->user->name ?? 'N/A',
                    ],
                ],
            ],
            'hasApplied' => $hasApplied,
            'application' => $existingApplication,
            'buyerFiles' => $buyerFiles,
            'cartCount' => $cartCount,
            'favoriteCount' => $favoriteCount,
            'compareCount' => $compareCount,
            'categories' => $categories,
            'jobsPreview' => $jobsPreview,
            'logisticsAgentsPreview' => $logisticsAgentsPreview,
            'favoriteIds' => $favoriteIds,
            'compareIds' => $compareIds,
            'searchType' => 'jobs',
            'searchPlaceholder' => 'Search jobs by title, department, or company...',
            'searchRoute' => '/jobs',
        ]);
    }
}

