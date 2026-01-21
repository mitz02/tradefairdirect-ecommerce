<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorJob;
use App\Models\AdminJobSetting;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\DB;

class VendorJobController extends Controller
{
    public function index(): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        $jobs = VendorJob::where('vendor_id', $vendor->id)
            ->withCount('applications')
            ->latest()
            ->paginate(15);
        
        $adminJobSettings = AdminJobSetting::getSettings();
        
        return Inertia::render('vendor/Jobs', [
            'jobs' => $jobs,
            'adminJobSettings' => $adminJobSettings,
        ]);
    }

    public function create(): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        $adminJobSettings = AdminJobSetting::getSettings();
        
        return Inertia::render('vendor/jobs/Create', [
            'adminJobSettings' => $adminJobSettings,
        ]);
    }

    public function edit(VendorJob $vendorJob): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor || $vendorJob->vendor_id !== $vendor->id) {
            abort(403);
        }
        
        $adminJobSettings = AdminJobSetting::getSettings();
        
        return Inertia::render('vendor/jobs/Edit', [
            'job' => $vendorJob,
            'adminJobSettings' => $adminJobSettings,
        ]);
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        $jobSettings = AdminJobSetting::getSettings();
        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'department' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'description' => 'required|string',
            'required_file_types' => 'nullable|array',
            'required_file_types.*' => 'string|max:255',
            'salary_type' => 'nullable|in:fixed,range,negotiable',
            'salary_amount' => 'nullable|numeric|min:0|required_if:salary_type,fixed',
            'salary_min' => 'nullable|numeric|min:0|required_if:salary_type,range',
            'salary_max' => 'nullable|numeric|min:0|required_if:salary_type,range|gte:salary_min',
            'salary_currency' => 'nullable|string|max:3',
        ]);
        
        // Clean up salary fields based on type
        if ($validated['salary_type'] === 'fixed') {
            $validated['salary_min'] = null;
            $validated['salary_max'] = null;
        } elseif ($validated['salary_type'] === 'range') {
            $validated['salary_amount'] = null;
        } else {
            // negotiable
            $validated['salary_amount'] = null;
            $validated['salary_min'] = null;
            $validated['salary_max'] = null;
        }
        
        $validated['vendor_id'] = $vendor->id;
        $validated['status'] = 'open';
        $validated['approval_status'] = 'pending';
        $validated['is_paid'] = $jobSettings->job_posting_is_paid ?? false;
        $validated['posting_price'] = $jobSettings->job_posting_price ?? 0.00;
        
        // If job posting requires payment, check wallet balance
        if ($validated['is_paid'] && $validated['posting_price'] > 0) {
            $requiredAmount = $validated['posting_price'];
            $currentBalance = $vendor->wallet_balance ?? 0;
            
            // Check if vendor has sufficient balance
            if ($currentBalance < $requiredAmount) {
                return back()->withErrors([
                    'wallet' => "Insufficient wallet balance. You need $" . number_format($requiredAmount, 2) . " but you only have $" . number_format($currentBalance, 2) . ". Please fund your wallet first."
                ])->withInput();
            }
            
            // Deduct from wallet and create job
            DB::transaction(function () use ($vendor, $requiredAmount, $validated) {
                // Deduct from wallet
                $vendor->decrement('wallet_balance', $requiredAmount);
                
                // Mark payment as completed
                $validated['payment_status'] = true;
                $validated['payment_reference'] = 'WALLET-' . time() . '-' . uniqid();
                
                // Create job
                $job = VendorJob::create($validated);
                
                // Create notification for admin about new job pending approval
                \App\Models\AdminNotification::create([
                    'admin_id' => null, // For all admins
                    'type' => 'job_pending',
                    'title' => 'New Job Pending Approval',
                    'message' => "Vendor {$vendor->store_name} posted a new job '{$job->title}' that requires approval.",
                    'link' => "/admin/jobs/{$job->id}",
                    'is_read' => false,
                ]);
            });
            
            return redirect()->route('vendor.jobs.index')
                ->with('success', 'Job posted successfully. $' . number_format($requiredAmount, 2) . ' has been deducted from your wallet balance.');
        }
        
        // Free posting - create job directly
        $validated['payment_status'] = true; // Free jobs are considered paid
        $job = VendorJob::create($validated);
        
        // Create notification for admin about new job pending approval
        \App\Models\AdminNotification::create([
            'admin_id' => null, // For all admins
            'type' => 'job_pending',
            'title' => 'New Job Pending Approval',
            'message' => "Vendor {$vendor->store_name} posted a new job '{$job->title}' that requires approval.",
            'link' => "/admin/jobs/{$job->id}",
            'is_read' => false,
        ]);
        
        return redirect()->route('vendor.jobs.index')
            ->with('success', 'Job posted successfully. It will be reviewed by admin before going live.');
    }

    public function update(Request $request, VendorJob $vendorJob)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor || $vendorJob->vendor_id !== $vendor->id) {
            abort(403);
        }
        
        // Vendors can now edit their jobs regardless of approval status
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'department' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'description' => 'required|string',
            'status' => 'nullable|in:open,closed',
            'required_file_types' => 'nullable|array',
            'required_file_types.*' => 'string|max:255',
            'salary_type' => 'nullable|in:fixed,range,negotiable',
            'salary_amount' => 'nullable|numeric|min:0|required_if:salary_type,fixed',
            'salary_min' => 'nullable|numeric|min:0|required_if:salary_type,range',
            'salary_max' => 'nullable|numeric|min:0|required_if:salary_type,range|gte:salary_min',
            'salary_currency' => 'nullable|string|max:3',
        ]);
        
        // Clean up salary fields based on type
        if ($validated['salary_type'] === 'fixed') {
            $validated['salary_min'] = null;
            $validated['salary_max'] = null;
        } elseif ($validated['salary_type'] === 'range') {
            $validated['salary_amount'] = null;
        } else {
            // negotiable
            $validated['salary_amount'] = null;
            $validated['salary_min'] = null;
            $validated['salary_max'] = null;
        }
        
        // Set approval status to pending when vendor updates a job
        // This ensures the job needs to be re-reviewed by admin after edits
        $validated['approval_status'] = 'pending';
        $validated['rejection_reason'] = null;
        
        // Update the job
        $vendorJob->update($validated);
        
        // Create notification for admin about job pending approval
        \App\Models\AdminNotification::create([
            'admin_id' => null, // For all admins
            'type' => 'job_pending',
            'title' => 'Job Updated - Pending Approval',
            'message' => "Vendor {$vendor->store_name} updated job '{$vendorJob->title}' that requires re-approval.",
            'link' => "/admin/jobs/{$vendorJob->id}",
            'is_read' => false,
        ]);
        
        return redirect()->route('vendor.jobs.index')
            ->with('success', 'Job updated successfully. It will be reviewed by admin before going live.');
    }

    public function destroy(VendorJob $vendorJob)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor || $vendorJob->vendor_id !== $vendor->id) {
            abort(403);
        }
        
        $vendorJob->delete();
        
        return redirect()->route('vendor.jobs.index')
            ->with('success', 'Job deleted successfully.');
    }

    public function toggleStatus(Request $request, VendorJob $vendorJob)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor || $vendorJob->vendor_id !== $vendor->id) {
            abort(403);
        }
        
        $vendorJob->update([
            'status' => $request->status === 'open' ? 'closed' : 'open'
        ]);
        
        return back()->with('success', 'Job status updated successfully.');
    }

    public function showApplications(VendorJob $vendorJob)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor || $vendorJob->vendor_id !== $vendor->id) {
            abort(403);
        }
        
        $applications = $vendorJob->applications()
            ->with(['buyer.user', 'job'])
            ->latest()
            ->get();
        
        // Format application files for display
        $applications->transform(function ($application) {
            $files = [];
            
            // Add resume if exists
            if ($application->resume_path) {
                $files[] = [
                    'name' => 'Resume',
                    'path' => $application->resume_path,
                    'type' => 'resume'
                ];
            }
            
            // Add application files if exists
            if ($application->application_files && is_array($application->application_files)) {
                foreach ($application->application_files as $file) {
                    if (is_array($file) && isset($file['path'])) {
                        $files[] = [
                            'name' => $file['name'] ?? 'Document',
                            'path' => $file['path'],
                            'type' => $file['type'] ?? 'document'
                        ];
                    } elseif (is_string($file)) {
                        $files[] = [
                            'name' => 'Document',
                            'path' => $file,
                            'type' => 'document'
                        ];
                    }
                }
            }
            
            // Add selected files if exists
            if ($application->selected_files && is_array($application->selected_files)) {
                foreach ($application->selected_files as $file) {
                    if (is_array($file) && isset($file['path'])) {
                        $files[] = [
                            'name' => $file['name'] ?? 'Document',
                            'path' => $file['path'],
                            'type' => $file['type'] ?? 'document'
                        ];
                    } elseif (is_string($file)) {
                        $files[] = [
                            'name' => 'Document',
                            'path' => $file,
                            'type' => 'document'
                        ];
                    }
                }
            }
            
            $application->formatted_files = $files;
            return $application;
        });
        
        return Inertia::render('vendor/jobs/Applications', [
            'job' => $vendorJob,
            'applications' => $applications,
        ]);
    }
}

