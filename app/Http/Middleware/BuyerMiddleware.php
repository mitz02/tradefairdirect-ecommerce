<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BuyerMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return redirect()->route('buyer.login', [
                'redirect' => $request->url()
            ])->with('error', 'Please login to access this page.');
        }

        // Allow all authenticated users (buyers, vendors, logistics, admin) to access buyer routes
        // This enables vendors and logistics to purchase products as buyers
        $user = auth()->user();
        
        // All authenticated users can access buyer functionality
        return $next($request);
    }
}
