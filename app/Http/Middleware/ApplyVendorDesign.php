<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Vendor;
use Symfony\Component\HttpFoundation\Response;

class ApplyVendorDesign
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if route has 'slug' parameter (vendor storefront route)
        if ($request->route()->hasParameter('slug')) {
            $slug = $request->route('slug');
            $vendor = Vendor::where('store_slug', $slug)
                ->orWhere('id', $slug)
                ->first();
            
            if ($vendor) {
                // Set vendor design in session for use in views
                session([
                    'vendor_design' => $vendor->store_design ?? 'classic_grid',
                    'vendor_accent' => $vendor->accent_color ?? '#F68B1E',
                    'vendor_id' => $vendor->id,
                ]);
                
                // Share vendor data with Inertia
                if (class_exists(\Inertia\Inertia::class)) {
                    \Inertia\Inertia::share([
                        'vendor_design' => $vendor->store_design ?? 'classic_grid',
                        'vendor_accent' => $vendor->accent_color ?? '#F68B1E',
                    ]);
                }
            }
        }
        
        return $next($request);
    }
}
