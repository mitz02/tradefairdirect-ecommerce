<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckVendorKyc
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();
        
        if (!$user || !$user->vendor) {
            return redirect()->route('vendor.dashboard')
                ->with('error', 'Vendor profile not found.');
        }

        $vendor = $user->vendor;

        // Check if KYC is approved
        if ($vendor->kyc_status !== 'approved') {
            if ($vendor->kyc_status === 'pending') {
                return redirect()->route('vendor.kyc.index')
                    ->with('error', 'Please complete your KYC verification before creating products or jobs.');
            } elseif ($vendor->kyc_status === 'submitted') {
                return redirect()->route('vendor.kyc.index')
                    ->with('info', 'Your KYC is pending admin approval. Please wait for approval before creating products or jobs.');
            } elseif ($vendor->kyc_status === 'rejected') {
                return redirect()->route('vendor.kyc.index')
                    ->with('error', 'Your KYC was rejected. Please resubmit with corrected documents.');
            }
        }

        return $next($request);
    }
}
