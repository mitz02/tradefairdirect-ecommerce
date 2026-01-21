<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class VendorJobPaymentController extends Controller
{
    public function show(VendorJob $vendorJob)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor || $vendorJob->vendor_id !== $vendor->id) {
            abort(403);
        }
        
        if ($vendorJob->payment_status) {
            return redirect()->route('vendor.jobs.index')
                ->with('info', 'This job posting has already been paid for.');
        }
        
        return \Inertia\Inertia::render('vendor/jobs/Payment', [
            'job' => $vendorJob,
        ]);
    }

    public function initialize(Request $request, VendorJob $vendorJob)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor || $vendorJob->vendor_id !== $vendor->id) {
            abort(403);
        }
        
        if ($vendorJob->payment_status) {
            return back()->with('error', 'Payment already completed.');
        }
        
        $amount = $vendorJob->posting_price * 100; // Convert to kobo (Paystack uses smallest currency unit)
        $email = $user->email;
        $reference = $vendorJob->payment_reference ?? 'JOB-' . $vendorJob->id . '-' . time();
        
        // Update payment reference if not set
        if (!$vendorJob->payment_reference) {
            $vendorJob->update(['payment_reference' => $reference]);
        }
        
        // Initialize Paystack payment
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . config('services.paystack.secret_key'),
            'Content-Type' => 'application/json',
        ])->post('https://api.paystack.co/transaction/initialize', [
            'email' => $email,
            'amount' => $amount,
            'reference' => $reference,
            'callback_url' => route('vendor.jobs.payment.callback'),
            'metadata' => [
                'job_id' => $vendorJob->id,
                'vendor_id' => $vendor->id,
                'type' => 'job_posting',
            ],
        ]);
        
        if ($response->successful()) {
            $data = $response->json();
            return redirect($data['data']['authorization_url']);
        }
        
        return back()->withErrors(['payment' => 'Failed to initialize payment. Please try again.']);
    }

    public function callback(Request $request)
    {
        $reference = $request->query('reference');
        
        if (!$reference) {
            return redirect()->route('vendor.jobs.index')
                ->with('error', 'Invalid payment reference.');
        }
        
        // Verify payment with Paystack
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . config('services.paystack.secret_key'),
        ])->get("https://api.paystack.co/transaction/verify/{$reference}");
        
        if ($response->successful()) {
            $data = $response->json();
            
            if ($data['status'] && $data['data']['status'] === 'success') {
                $metadata = $data['data']['metadata'];
                $jobId = $metadata['job_id'] ?? null;
                
                if ($jobId) {
                    $job = VendorJob::find($jobId);
                    if ($job && !$job->payment_status) {
                        $job->update([
                            'payment_status' => true,
                        ]);
                        
                        return redirect()->route('vendor.jobs.index')
                            ->with('success', 'Payment successful! Your job posting is now pending admin approval.');
                    }
                }
            }
        }
        
        return redirect()->route('vendor.jobs.index')
            ->with('error', 'Payment verification failed. Please contact support.');
    }
}

