<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerJobApplication;
use App\Models\Buyer\BuyerFile;
use App\Models\VendorJob;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BuyerJobController extends Controller
{
    /**
     * Display a listing of available jobs
     */
    public function index(Request $request): Response
    {
        // Allow both authenticated and unauthenticated users to view jobs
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

        // Filters
        if ($request->has('vendor_id') && $request->vendor_id) {
            $query->where('vendor_id', $request->vendor_id);
        }

        if ($request->has('department') && $request->department) {
            $query->where('department', 'like', "%{$request->department}%");
        }

        if ($request->has('min_salary') && $request->min_salary) {
            $query->where('salary_max', '>=', $request->min_salary);
        }

        $jobs = $query->paginate(15);

        return Inertia::render('buyer/jobs/Index', [
            'jobs' => $jobs,
            'filters' => $request->only(['vendor_id', 'department', 'min_salary']),
        ]);
    }

    /**
     * Display the specified job
     */
    public function show(Request $request, $jobId): Response
    {
        $job = VendorJob::with(['vendor.user'])
            ->withCount('applications')
            ->findOrFail($jobId);

        // Check if user has already applied (if authenticated)
        $hasApplied = false;
        $existingApplication = null;
        $buyerFiles = collect([]);
        
        if (auth()->check()) {
            $buyer = auth()->user();
            $existingApplication = BuyerJobApplication::where('buyer_id', $buyer->id)
                ->where('job_id', $jobId)
                ->first();
            $hasApplied = $existingApplication !== null;

            // Get buyer's uploaded files
            $buyerFiles = BuyerFile::where('buyer_id', $buyer->id)
                ->where('is_active', true)
                ->latest()
                ->get();
            
            // If no files exist, check if there's an is_active column, if not, just get all files
            if ($buyerFiles->isEmpty()) {
                $buyerFiles = BuyerFile::where('buyer_id', $buyer->id)
                    ->latest()
                    ->get();
            }
        }

        // Get cart count and categories for MainLayout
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

        // Get logistics agents preview for header
        $logisticsAgentsPreview = collect([]);
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('logistics_users')) {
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

        return Inertia::render('buyer/jobs/Show', [
            'job' => [
                'id' => $job->id,
                'title' => $job->title,
                'department' => $job->department,
                'description' => $job->description,
                'requirements' => $job->requirements,
                'location' => $job->location,
                'type' => $job->type,
                'salary_min' => $job->salary_min,
                'salary_max' => $job->salary_max,
                'created_at' => $job->created_at->format('M d, Y'),
                'applicants_count' => $job->applications_count ?? 0,
                'required_file_types' => $job->required_file_types ?? [],
                'vendor' => [
                    'id' => $job->vendor->id ?? null,
                    'store_name' => $job->vendor->store_name ?? 'N/A',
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

    /**
     * Show the job application form
     */
    public function showApplyForm(Request $request, $jobId)
    {
        // Check if user is authenticated and is a buyer/customer
        if (!auth()->check()) {
            return redirect()->route('buyer.login', ['redirect' => route('buyer.jobs.apply.show', $jobId)])
                ->with('error', 'Please login as a buyer to apply for this job.');
        }
        
        $user = auth()->user();
        if (!in_array($user->role, ['buyer', 'customer'])) {
            return redirect()->route('buyer.login', ['redirect' => route('buyer.jobs.apply.show', $jobId)])
                ->with('error', 'You must register as a buyer to apply for jobs.');
        }

        $buyer = auth()->user();
        $job = VendorJob::with(['vendor.user'])->findOrFail($jobId);

        // Check if already applied
        $existingApplication = BuyerJobApplication::where('buyer_id', $buyer->id)
            ->where('job_id', $jobId)
            ->first();

        if ($existingApplication) {
            return redirect()->route('buyer.jobs.show', $jobId)
                ->with('error', 'You have already applied for this job.');
        }

        // Get cart count and categories for MainLayout
        $cartCount = $buyer->buyerCart()->count();
        $favoriteCount = $buyer->buyerFavorites()->count();
        $compareCount = $buyer->buyerCompares()->count();
        $favoriteIds = $buyer->buyerFavorites()->pluck('product_id')->toArray();
        $compareIds = $buyer->buyerCompares()->pluck('product_id')->toArray();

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
            if (\Illuminate\Support\Facades\Schema::hasTable('logistics_users')) {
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

        return Inertia::render('buyer/jobs/Apply', [
            'job' => [
                'id' => $job->id,
                'title' => $job->title,
                'department' => $job->department,
                'description' => $job->description,
                'requirements' => $job->requirements,
                'location' => $job->location,
                'type' => $job->type,
                'salary_min' => $job->salary_min,
                'salary_max' => $job->salary_max,
                'salary_currency' => $job->salary_currency ?? 'NGN',
                'created_at' => $job->created_at->format('M d, Y'),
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

    /**
     * Apply for a job
     */
    public function apply(Request $request, $jobId)
    {
        // Check if user is authenticated and is a buyer/customer
        if (!auth()->check()) {
            return redirect()->route('buyer.login', ['redirect' => route('buyer.jobs.apply.show', $jobId)])
                ->with('error', 'Please login as a buyer to apply for this job.');
        }
        
        $user = auth()->user();
        if (!in_array($user->role, ['buyer', 'customer'])) {
            return redirect()->route('buyer.login', ['redirect' => route('buyer.jobs.apply.show', $jobId)])
                ->with('error', 'You must register as a buyer to apply for jobs.');
        }

        $buyer = auth()->user();

        $job = VendorJob::with('vendor')->findOrFail($jobId);

        // Check if already applied
        $existingApplication = BuyerJobApplication::where('buyer_id', $buyer->id)
            ->where('job_id', $jobId)
            ->first();

        if ($existingApplication) {
            return back()->withErrors(['job' => 'You have already applied for this job.']);
        }

        $settings = \App\Models\AdminJobSetting::getSettings();
        $allowedTypes = $settings->allowed_file_types ?? ['pdf', 'doc', 'docx', 'txt'];
        
        // Check if job requires specific file types
        $requiredFileTypes = $job->required_file_types ?? [];
        
        $validationRules = [
            'application_data' => 'nullable|array',
        ];
        
        // Only require files if there are required file types
        if (!empty($requiredFileTypes)) {
            $validationRules['files'] = 'required|array|min:' . count($requiredFileTypes) . '|max:' . count($requiredFileTypes);
            $validationRules['files.*'] = 'file|mimes:' . implode(',', $allowedTypes) . '|max:10240'; // 10MB max
            $validationRules['file_titles'] = 'required|array|min:' . count($requiredFileTypes) . '|max:' . count($requiredFileTypes);
            $validationRules['file_titles.*'] = 'required|string|max:255';
        } else {
            // Optional files if no required types
            $validationRules['files'] = 'nullable|array|max:5';
            $validationRules['files.*'] = 'file|mimes:' . implode(',', $allowedTypes) . '|max:10240';
            $validationRules['file_titles'] = 'nullable|array|max:5';
            $validationRules['file_titles.*'] = 'nullable|string|max:255';
        }
        
        $validated = $request->validate($validationRules);

        // Upload files and store paths
        $uploadedFiles = [];
        
        if ($request->hasFile('files') && is_array($request->file('files'))) {
            $fileTitles = $validated['file_titles'] ?? [];
            
            foreach ($request->file('files') as $index => $file) {
                $path = $file->store('buyer_job_applications', 'public');
                $title = $fileTitles[$index] ?? $file->getClientOriginalName();
                
                $uploadedFiles[] = [
                    'title' => $title,
                    'file_path' => '/storage/' . $path,
                    'file_name' => $file->getClientOriginalName(),
                    'file_type' => $file->getClientOriginalExtension(),
                    'file_size' => $file->getSize(),
                ];
            }
        }
        
        // Validate required file types are covered
        if (!empty($requiredFileTypes)) {
            if (count($uploadedFiles) < count($requiredFileTypes)) {
                return back()->withErrors([
                    'files' => 'Please upload all required documents: ' . implode(', ', array_map('ucfirst', $requiredFileTypes))
                ]);
            }
            
            $uploadedFileTitles = array_map('strtolower', array_column($uploadedFiles, 'title'));
            $missingTypes = array_diff($requiredFileTypes, $uploadedFileTitles);
            
            if (!empty($missingTypes)) {
                return back()->withErrors([
                    'files' => 'Please upload files for: ' . implode(', ', array_map('ucfirst', $missingTypes))
                ]);
            }
        }

        $application = BuyerJobApplication::create([
            'buyer_id' => $buyer->id,
            'job_id' => $jobId,
            'application_files' => $uploadedFiles,
            'application_data' => $validated['application_data'] ?? [],
            'status' => 'pending',
        ]);

        // Create notification for vendor
        \App\Models\VendorNotification::create([
            'vendor_id' => $job->vendor_id,
            'type' => 'job_application',
            'title' => 'New Job Application',
            'message' => "{$buyer->name} applied for {$job->title}",
            'data' => ['application_id' => $application->id, 'job_id' => $jobId],
            'is_read' => false,
        ]);

        // Create notification for admin
        $vendorName = $job->vendor->store_name ?? 'Vendor';
        \App\Models\AdminNotification::create([
            'admin_id' => null, // For all admins
            'type' => 'job_application',
            'title' => 'New Job Application',
            'message' => "{$buyer->name} applied for job '{$job->title}' posted by {$vendorName}",
            'link' => "/admin/jobs/{$jobId}",
            'is_read' => false,
        ]);

        return back()->with('success', 'Application submitted successfully.');
    }

    /**
     * Display buyer's job applications
     */
    public function applications(): Response
    {
        $buyer = auth()->user();
        
        $applications = $buyer->buyerJobApplications()
            ->with(['job.vendor.user'])
            ->latest()
            ->paginate(15);

        return Inertia::render('buyer/jobs/Applications', [
            'applications' => $applications,
        ]);
    }

    /**
     * Display application detail
     */
    public function applicationDetail($applicationId): Response
    {
        $buyer = auth()->user();
        
        $application = BuyerJobApplication::where('id', $applicationId)
            ->where('buyer_id', $buyer->id)
            ->with(['job.vendor.user'])
            ->firstOrFail();

        return Inertia::render('buyer/jobs/ApplicationDetail', [
            'application' => $application,
        ]);
    }
}
