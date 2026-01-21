<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VendorKycVerifiedMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $vendor = auth()->user()->vendor;

        if (!$vendor || $vendor->kyc_status !== 'verified') {
            return redirect()->route('vendor.settings.index')->with('warning', 'Please complete KYC verification to access this feature.');
        }

        return $next($request);
    }
}
