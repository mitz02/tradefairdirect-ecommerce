<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogisticsMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return redirect()->route('logistics.login');
        }

        $user = auth()->user();
        if (!in_array($user->role, ['logistics', 'customer'])) {
            abort(403, 'Access denied. Logistics access only.');
        }

        // Check if logistics user profile exists
        $logisticsUser = $user->logisticsUser;
        if (!$logisticsUser) {
            // Allow access to dashboard to complete profile/KYC
            return $next($request);
        }

        // Allow access even if pending - they can complete KYC
        // Only block if rejected or suspended
        if ($logisticsUser->status === 'rejected') {
            return redirect()->route('logistics.pending')->with('error', 'Your account has been rejected. Please contact support.');
        }

        if ($logisticsUser->status === 'suspended') {
            return redirect()->route('logistics.pending')->with('error', 'Your account has been suspended. Please contact support.');
        }

        return $next($request);
    }
}
