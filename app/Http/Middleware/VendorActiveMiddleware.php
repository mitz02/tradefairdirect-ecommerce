<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VendorActiveMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $vendor = auth()->user()->vendor;

        if (!$vendor || $vendor->status !== 'active') {
            auth()->logout();
            return redirect()->route('vendor.login')->withErrors(['error' => 'Your vendor account is not active.']);
        }

        return $next($request);
    }
}
