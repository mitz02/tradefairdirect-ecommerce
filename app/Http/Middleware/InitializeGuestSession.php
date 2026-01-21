<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\GuestSession;
use Symfony\Component\HttpFoundation\Response;

class InitializeGuestSession
{
    /**
     * Handle an incoming request.
     * Initialize guest session if user is not authenticated
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Only initialize for non-authenticated users
        if (!auth()->check()) {
            $token = $request->cookie('guest_token');
            
            // Get or create guest session
            $guestSession = GuestSession::getOrCreateSession($request);
            
            // Set cookie if not already set or token changed
            if ($token !== $guestSession->guest_token) {
                $cookie = cookie('guest_token', $guestSession->guest_token, 60 * 24 * 30);
                return $next($request)->cookie($cookie);
            }
        }

        return $next($request);
    }
}
