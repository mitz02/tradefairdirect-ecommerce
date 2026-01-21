<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VendorJob;
use App\Models\AdminJobSetting;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminJobController extends Controller
{
    public function index(Request $request): Response
    {
        $query = VendorJob::with(['vendor.user'])
            ->withCount('applications')
            ->latest();

        // Search
        if ($request->has('search') && $request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                  ->orWhere('description', 'like', '%' . $request->search . '%')
                  ->orWhere('department', 'like', '%' . $request->search . '%');
            });
        }

        // Filter by approval status
        if ($request->has('approval_status') && $request->approval_status) {
            $query->where('approval_status', $request->approval_status);
        }

        // Filter by payment status
        if ($request->has('payment_status') && $request->payment_status) {
            if ($request->payment_status === 'paid') {
                $query->where('payment_status', true);
            } elseif ($request->payment_status === 'unpaid') {
                $query->where(function ($q) {
                    $q->where('payment_status', false)
                      ->orWhere('is_paid', false);
                });
            }
        }

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        $jobs = $query->paginate(15);
        
        // Format vendor logos and ensure salary currency is set
        $jobs->getCollection()->transform(function ($job) {
            if ($job->vendor && $job->vendor->store_logo) {
                $logo = $job->vendor->store_logo;
                if (!str_starts_with($logo, 'http') && !str_starts_with($logo, '/')) {
                    $job->vendor->store_logo = '/storage/' . $logo;
                }
            }
            // Ensure salary_currency has a default value if not set
            if (!$job->salary_currency && ($job->salary_min || $job->salary_max)) {
                $job->salary_currency = 'NGN';
            }
            return $job;
        });

        return Inertia::render('admin/jobs/Index', [
            'jobs' => $jobs,
            'filters' => $request->only(['search', 'approval_status', 'payment_status', 'status']),
        ]);
    }

    public function approve(VendorJob $vendorJob)
    {
        $vendorJob->update([
            'approval_status' => 'approved',
            'approved_at' => now(),
        ]);

        return back()->with('success', 'Job approved successfully.');
    }

    public function reject(Request $request, VendorJob $vendorJob)
    {
        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        $vendorJob->update([
            'approval_status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        return back()->with('success', 'Job rejected successfully.');
    }

    public function settings(): Response
    {
        $settings = AdminJobSetting::getSettings();

        return Inertia::render('admin/jobs/Settings', [
            'settings' => $settings,
        ]);
    }

    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'job_posting_is_paid' => 'required|boolean',
            'job_posting_price' => 'required|numeric|min:0',
            'max_buyer_files' => 'required|integer|min:1|max:10',
            'allowed_file_types' => 'required|array',
            'allowed_file_types.*' => 'string|in:pdf,doc,docx,txt',
            'auto_delete_enabled' => 'required|boolean',
            'auto_delete_period_value' => 'required|integer|min:1|max:365',
            'auto_delete_period_unit' => 'required|string|in:days,weeks,months',
        ]);

        $settings = AdminJobSetting::getSettings();
        $settings->update($validated);

        return back()->with('success', 'Job settings updated successfully.');
    }

    public function show(VendorJob $vendorJob): Response
    {
        $vendorJob->load([
            'vendor.user',
            'applications' => function ($query) {
                $query->with(['buyer'])->latest();
            }
        ]);
        
        // Format vendor logo for display
        if ($vendorJob->vendor && $vendorJob->vendor->store_logo) {
            $logo = $vendorJob->vendor->store_logo;
            if (!str_starts_with($logo, 'http') && !str_starts_with($logo, '/')) {
                $vendorJob->vendor->store_logo = '/storage/' . $logo;
            }
        }
        
        // Ensure salary_currency has a default value if not set
        if (!$vendorJob->salary_currency && ($vendorJob->salary_min || $vendorJob->salary_max)) {
            $vendorJob->salary_currency = 'NGN';
        }

        // Format application files for display
        $vendorJob->applications->transform(function ($application) {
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
                    if (is_array($file) && isset($file['file_path'])) {
                        $files[] = [
                            'name' => $file['title'] ?? ($file['file_name'] ?? 'Document'),
                            'path' => $file['file_path'],
                            'type' => $file['file_type'] ?? 'document',
                            'size' => $file['file_size'] ?? null
                        ];
                    } elseif (is_array($file) && isset($file['path'])) {
                        $files[] = [
                            'name' => $file['title'] ?? ($file['name'] ?? 'Document'),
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

        return Inertia::render('admin/jobs/Show', [
            'job' => $vendorJob,
        ]);
    }

    public function edit(VendorJob $vendorJob): Response
    {
        $vendorJob->load(['vendor.user']);

        return Inertia::render('admin/jobs/Edit', [
            'job' => $vendorJob,
        ]);
    }

    public function update(Request $request, VendorJob $vendorJob)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'department' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'description' => 'required|string',
            'status' => 'required|in:open,closed',
            'approval_status' => 'required|in:pending,approved,rejected',
            'rejection_reason' => 'nullable|string|max:500',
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

        $vendorJob->update($validated);

        return redirect()->route('admin.jobs.index')
            ->with('success', 'Job updated successfully.');
    }

    public function destroy(VendorJob $vendorJob)
    {
        $vendorJob->delete();

        return redirect()->route('admin.jobs.index')
            ->with('success', 'Job deleted successfully.');
    }
}

