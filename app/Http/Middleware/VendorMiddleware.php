<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VendorMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return redirect()->route('vendor.login')
                ->with('error', 'Please log in to access this page.');
        }

        $user = auth()->user();
        
        // Allow both 'vendor' and 'admin' roles, or any user with a vendor profile
        if (!in_array($user->role, ['vendor', 'admin']) && !$user->vendor) {
            auth()->logout();
            return redirect()->route('vendor.login')
                ->with('error', 'You do not have permission to access the vendor dashboard.');
        }

        return $next($request);
    }
}
