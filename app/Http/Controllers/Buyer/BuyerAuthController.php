<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;

class BuyerAuthController extends Controller
{
    /**
     * Show the buyer login form
     */
    public function showLoginForm(): Response
    {
        return Inertia::render('buyer/auth/BuyerLogin');
    }

    /**
     * Handle buyer login
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'remember' => 'boolean',
        ]);

        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $user = Auth::user();

            // Check if user is a buyer/customer
            if (!in_array($user->role, ['buyer', 'customer'])) {
                Auth::logout();
                throw ValidationException::withMessages([
                    'email' => 'These credentials do not match our records for buyer accounts.',
                ]);
            }

            $request->session()->regenerate();

            // Transfer guest cart to user cart
            $this->transferGuestCartToUser($user, $request);

            // Check for redirect parameter or intended URL
            $redirectUrl = $request->get('redirect') 
                ?? $request->session()->get('redirect_after_login')
                ?? null;
            
            if ($redirectUrl) {
                // Validate redirect URL to prevent open redirects
                $redirectUrl = $this->validateRedirectUrl($redirectUrl);
                if ($redirectUrl) {
                    $request->session()->forget('redirect_after_login');
                    return redirect($redirectUrl)->with('success', 'Successfully logged in! You\'ll be redirected back to the store.');
                }
            }

            return redirect()->intended(route('buyer.dashboard'));
        }

        throw ValidationException::withMessages([
            'email' => 'These credentials do not match our records.',
        ]);
    }

    /**
     * Show the buyer registration form
     */
    public function showRegistrationForm(): Response
    {
        return Inertia::render('buyer/auth/BuyerRegister');
    }

    /**
     * Handle buyer registration
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'phone' => 'nullable|string|max:20',
            'referral_code' => 'nullable|string',
            'redirect' => 'nullable|string',
        ]);

        try {
            return \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $request) {
                // Generate unique referral code
                $referralCode = 'BUY-' . strtoupper(Str::random(8));
                while (\App\Models\User::where('referral_code', $referralCode)->exists()) {
                    $referralCode = 'BUY-' . strtoupper(Str::random(8));
                }

                // Create buyer user - use 'customer' role (buyers are customers)
                $user = \App\Models\User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => bcrypt($validated['password']),
                    'phone' => $validated['phone'] ?? null,
                    'role' => 'customer', // Buyers use 'customer' role
                    'wallet_balance' => 0,
                    'referral_code' => $referralCode,
                ]);

                // Handle referral if provided
                if (!empty($validated['referral_code'])) {
                    try {
                        $referral = \App\Models\Buyer\BuyerReferral::where('referral_code', $validated['referral_code'])->first();
                        if ($referral) {
                            $referral->increment('total_referrals');
                            $referral->increment('successful_referrals');
                            // Update referred_user_id if not set
                            if (!$referral->referred_user_id) {
                                $referral->referred_user_id = $user->id;
                                $referral->save();
                            }
                        }
                    } catch (\Exception $e) {
                        \Log::warning('Buyer registration: Failed to process referral code', [
                            'referral_code' => $validated['referral_code'],
                            'error' => $e->getMessage(),
                        ]);
                        // Continue anyway - referral processing is not critical
                    }
                }

                // Create buyer referral record
                try {
                    \App\Models\Buyer\BuyerReferral::create([
                        'buyer_id' => $user->id,
                        'referral_code' => $referralCode,
                        'is_active' => true,
                    ]);
                } catch (\Exception $e) {
                    \Log::error('Buyer registration: Failed to create buyer referral record', [
                        'user_id' => $user->id,
                        'referral_code' => $referralCode,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ]);
                    // This is critical - if referral record creation fails, we should rollback
                    throw new \Exception('Failed to create referral record. Please try again.');
                }

                // Log in the buyer
                Auth::login($user);
                $request->session()->regenerate();

                // Transfer guest cart to user cart
                $this->transferGuestCartToUser($user, $request);

                $redirectUrl = $request->get('redirect') 
                    ?? $request->session()->get('redirect_after_login')
                    ?? null;

                if ($redirectUrl) {
                    // Validate redirect URL to prevent open redirects
                    $redirectUrl = $this->validateRedirectUrl($redirectUrl);
                    if ($redirectUrl) {
                        $request->session()->forget('redirect_after_login');
                        return redirect($redirectUrl)->with('success', 'Registration successful! Welcome to iMart. You\'ll be redirected back to the store.');
                    }
                }

                return redirect()->route('buyer.dashboard')->with('success', 'Registration successful! Welcome to your buyer dashboard.');
            });
        } catch (\Illuminate\Database\QueryException $e) {
            \Log::error('Buyer registration database error: ' . $e->getMessage());
            \Log::error('Buyer registration error trace: ' . $e->getTraceAsString());
            return back()->withErrors([
                'email' => 'Registration failed due to a database error. Please try again or contact support.',
            ])->withInput();
        } catch (\Exception $e) {
            \Log::error('Buyer registration error: ' . $e->getMessage());
            \Log::error('Buyer registration error trace: ' . $e->getTraceAsString());
            return back()->withErrors([
                'email' => 'Registration failed: ' . $e->getMessage(),
            ])->withInput();
        }
    }

    /**
     * Handle buyer logout
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('buyer.login')->with('success', 'You have been logged out successfully.');
    }

    /**
     * Redirect to Google OAuth
     */
    public function redirectToGoogle(Request $request)
    {
        // Store redirect URL in session if provided
        if ($request->has('redirect')) {
            $request->session()->put('google_oauth_redirect', $request->get('redirect'));
        }
        
        // Check if this is an auto-sign-in attempt from homepage
        if ($request->has('auto_signin') || session()->has('google_auto_signin')) {
            $request->session()->put('google_auto_signin', true);
        }
        
        return Socialite::driver('google')->redirect();
    }

    /**
     * Handle Google OAuth callback
     * Automatically creates a buyer account if user doesn't exist
     */
    public function handleGoogleCallback(Request $request)
    {
        try {
            // Get Google user data
            $googleUser = Socialite::driver('google')->user();
            
            if (!$googleUser || !$googleUser->getEmail()) {
                \Log::error('Google OAuth: Invalid user data received');
                return redirect()->route('buyer.login')
                    ->withErrors(['email' => 'Failed to retrieve your Google account information. Please try again.']);
            }

            // Use database transaction to ensure atomicity
            return \Illuminate\Support\Facades\DB::transaction(function () use ($googleUser, $request) {
                // Check if user exists by email
                $user = User::where('email', $googleUser->getEmail())->first();

                if ($user) {
                    // User exists - check if they're a buyer/customer
                    if (!in_array($user->role, ['buyer', 'customer'])) {
                        // User exists but with different role - try to convert to buyer if possible
                        // For now, we'll reject and show error, but log it for potential future conversion
                        \Log::info('Google OAuth: User exists with role ' . $user->role . ' but trying to login as buyer', [
                            'user_id' => $user->id,
                            'email' => $user->email,
                        ]);
                        
                        return redirect()->route('buyer.login')
                            ->withErrors(['email' => 'This Google account is associated with a different account type. Please use the appropriate login page.']);
                    }

                    // User exists and is a buyer - update email verification if Google says it's verified
                    if ($googleUser->user && isset($googleUser->user['email_verified']) && $googleUser->user['email_verified']) {
                        if (!$user->email_verified_at) {
                            $user->email_verified_at = now();
                            $user->save();
                        }
                    }
                } else {
                    // User doesn't exist - automatically create buyer account
                    \Log::info('Google OAuth: Creating new buyer account', [
                        'email' => $googleUser->getEmail(),
                        'name' => $googleUser->getName(),
                    ]);

                    // Generate unique referral code
                    $referralCode = 'BUY-' . strtoupper(Str::random(8));
                    while (User::where('referral_code', $referralCode)->exists()) {
                        $referralCode = 'BUY-' . strtoupper(Str::random(8));
                    }

                    // Create new buyer user
                    $user = User::create([
                        'name' => $googleUser->getName() ?: 'Google User',
                        'email' => $googleUser->getEmail(),
                        'password' => bcrypt(Str::random(32)), // Secure random password since using OAuth
                        'role' => 'customer', // Buyers use 'customer' role
                        'wallet_balance' => 0,
                        'referral_code' => $referralCode,
                        'email_verified_at' => ($googleUser->user && isset($googleUser->user['email_verified']) && $googleUser->user['email_verified']) 
                            ? now() 
                            : null, // Mark email as verified if Google confirms it
                    ]);

                    // Create buyer referral record
                    try {
                        \App\Models\Buyer\BuyerReferral::create([
                            'buyer_id' => $user->id,
                            'referral_code' => $referralCode,
                            'is_active' => true,
                        ]);
                    } catch (\Exception $e) {
                        \Log::warning('Google OAuth: Failed to create buyer referral record', [
                            'user_id' => $user->id,
                            'error' => $e->getMessage(),
                        ]);
                        // Continue anyway - referral record is not critical
                    }

                    \Log::info('Google OAuth: Successfully created buyer account', [
                        'user_id' => $user->id,
                        'email' => $user->email,
                    ]);
                }

                // Log in the user
                Auth::login($user);
                $request->session()->regenerate();

                // Transfer guest cart to user cart
                $this->transferGuestCartToUser($user, $request);

                // Check for redirect URL from session (set during OAuth redirect)
                $redirectUrl = $request->session()->get('google_oauth_redirect');
                if ($redirectUrl) {
                    $request->session()->forget('google_oauth_redirect');
                    $message = $user->wasRecentlyCreated 
                        ? 'Welcome! Your account has been created successfully. You\'ll be redirected back to the store.' 
                        : 'Successfully logged in! You\'ll be redirected back to the store.';
                    
                    return redirect($redirectUrl)->with('success', $message);
                }

                // Check if this was an auto-sign-in (from homepage detection)
                $isAutoSignIn = $request->session()->has('google_auto_signin') || 
                               ($request->header('Referer') && str_contains($request->header('Referer'), url('/')));
                
                // If auto-sign-in, redirect back to homepage, otherwise to dashboard
                if ($isAutoSignIn) {
                    $request->session()->forget('google_auto_signin');
                    $message = $user->wasRecentlyCreated 
                        ? 'Welcome! Your account has been created and you\'ve been signed in.' 
                        : 'Welcome back! You\'ve been automatically signed in.';
                    
                    return redirect()->route('home')
                        ->with('success', $message);
                }

                $message = $user->wasRecentlyCreated 
                    ? 'Welcome! Your account has been created successfully.' 
                    : 'Successfully logged in with Google!';

                return redirect()->intended(route('buyer.dashboard'))
                    ->with('success', $message);
            });
        } catch (\Illuminate\Database\QueryException $e) {
            \Log::error('Google OAuth database error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            return redirect()->route('buyer.login')
                ->withErrors(['email' => 'Account creation failed due to a database error. Please try again or contact support.']);
        } catch (\Laravel\Socialite\Two\InvalidStateException $e) {
            \Log::error('Google OAuth state error: ' . $e->getMessage());
            return redirect()->route('buyer.login')
                ->withErrors(['email' => 'Authentication session expired. Please try again.']);
        } catch (\Exception $e) {
            \Log::error('Google OAuth error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return redirect()->route('buyer.login')
                ->withErrors(['email' => 'Failed to authenticate with Google. Please try again.']);
        }
    }

    /**
     * Validate redirect URL to prevent open redirects
     * Only allow redirects to same domain or store URLs
     */
    private function validateRedirectUrl($url)
    {
        if (empty($url)) {
            return null;
        }

        // Parse the URL
        $parsed = parse_url($url);
        
        // If no scheme/host, treat as relative URL
        if (!isset($parsed['host'])) {
            // Allow relative URLs that start with /store/ or are relative paths
            if (str_starts_with($url, '/store/') || str_starts_with($url, '/')) {
                return $url;
            }
            return null;
        }

        // Check if URL is from same domain
        $appUrl = parse_url(config('app.url'));
        $appHost = $appUrl['host'] ?? null;
        
        if ($parsed['host'] === $appHost || $parsed['host'] === 'localhost' || $parsed['host'] === '127.0.0.1') {
            return $url;
        }

        // Reject external URLs for security
        return null;
    }

    /**
     * Transfer guest cart from cookies to user cart
     */
    private function transferGuestCartToUser($user, Request $request)
    {
        $guestCart = json_decode($request->cookie('guest_cart', '[]'), true);
        
        if (empty($guestCart) || !is_array($guestCart)) {
            return;
        }

        foreach ($guestCart as $item) {
            if (!isset($item['product_id']) || !isset($item['quantity'])) {
                continue;
            }

            // Check if product exists
            $product = \App\Models\VendorProduct::find($item['product_id']);
            if (!$product) {
                continue;
            }

            // Check if item already exists in cart
            $existingCartItem = \App\Models\Buyer\BuyerCart::where('buyer_id', $user->id)
                ->where('product_id', $item['product_id'])
                ->where('variation_id', $item['variation_id'] ?? null)
                ->first();

            if ($existingCartItem) {
                $existingCartItem->increment('quantity', $item['quantity']);
            } else {
                \App\Models\Buyer\BuyerCart::create([
                    'buyer_id' => $user->id,
                    'product_id' => $item['product_id'],
                    'variation_id' => $item['variation_id'] ?? null,
                    'quantity' => $item['quantity'],
                ]);
            }
        }

        // Clear guest cart cookie
        cookie()->queue(cookie()->forget('guest_cart'));
    }
}
