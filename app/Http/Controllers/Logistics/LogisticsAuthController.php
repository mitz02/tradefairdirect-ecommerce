<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\Controller;
use App\Models\Logistics\LogisticsUser;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LogisticsAuthController extends Controller
{
    /**
     * Show registration form
     */
    public function showRegistrationForm(): Response
    {
        return Inertia::render('logistics/auth/LogisticsRegister');
    }

    /**
     * Handle registration
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'phone' => 'required|string|regex:/^[0-9]{10,15}$/',
            'password' => 'required|string|min:8|confirmed',
            'referral_code' => 'nullable|string',
        ]);

        // Check if phone already exists in logistics_users
        if (\App\Models\Logistics\LogisticsUser::where('phone', $validated['phone'])->exists()) {
            return back()->withErrors([
                'phone' => 'This phone number is already registered.',
            ])->withInput();
        }

        try {
            return DB::transaction(function () use ($validated, $request) {
                // Create user account - try 'logistics' first, fallback to 'customer'
                $userData = [
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => Hash::make($validated['password']),
                    'phone' => $validated['phone'],
                    'email_verified_at' => null, // Email not verified yet
                ];

                // Try to create with 'logistics' role first
                try {
                    $userData['role'] = 'logistics';
                    $user = User::create($userData);
                } catch (\Illuminate\Database\QueryException $e) {
                    // If logistics role doesn't exist in enum, use 'customer'
                    if (str_contains($e->getMessage(), 'role') || str_contains($e->getMessage(), 'ENUM')) {
                        $userData['role'] = 'customer';
                        $user = User::create($userData);
                    } else {
                        throw $e; // Re-throw if it's a different error
                    }
                }

                // Create logistics user profile (pending approval)
                $logisticsUser = LogisticsUser::create([
                    'user_id' => $user->id,
                    'phone' => $validated['phone'],
                    'email' => $validated['email'],
                    'status' => 'pending', // Requires admin approval after KYC
                ]);

                // Handle referral if provided
                if (!empty($validated['referral_code'])) {
                    $referral = \App\Models\Logistics\LogisticsReferral::where('referral_code', $validated['referral_code'])->first();
                    if ($referral) {
                        $referral->increment('total_referrals');
                        $referral->increment('pending_referrals');
                    }
                }

                // Create referral record for this logistics user
                $referralCode = 'LOG-' . strtoupper(Str::random(8));
                while (\App\Models\Logistics\LogisticsReferral::where('referral_code', $referralCode)->exists()) {
                    $referralCode = 'LOG-' . strtoupper(Str::random(8));
                }

                \App\Models\Logistics\LogisticsReferral::create([
                    'logistics_user_id' => $logisticsUser->id,
                    'referral_code' => $referralCode,
                    'referral_link' => url('/logistics/register?ref=' . $referralCode),
                    'is_active' => true,
                ]);

                // Log in the user
                Auth::login($user);
                $request->session()->regenerate();

                // Redirect to dashboard (will show pending status if not approved)
                return redirect()->route('logistics.dashboard')->with('success', 'Registration successful! Please complete your profile and KYC verification.');
            });
        } catch (\Illuminate\Database\QueryException $e) {
            \Log::error('Logistics registration database error: ' . $e->getMessage());
            return back()->withErrors([
                'email' => 'Registration failed due to a database error. Please try again or contact support.',
            ])->withInput();
        } catch (\Exception $e) {
            \Log::error('Logistics registration error: ' . $e->getMessage());
            return back()->withErrors([
                'email' => 'Registration failed. Please try again.',
            ])->withInput();
        }
    }

    /**
     * Show login form
     */
    public function showLoginForm(): Response
    {
        return Inertia::render('logistics/auth/LogisticsLogin');
    }

    /**
     * Handle login
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string',
            'remember' => 'boolean',
        ]);

        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $user = Auth::user();

            // Check if user is logistics
            if (!in_array($user->role, ['logistics', 'customer'])) {
                Auth::logout();
                throw ValidationException::withMessages([
                    'email' => 'These credentials do not match our records for logistics accounts.',
                ]);
            }

            // Check logistics user status
            $logisticsUser = $user->logisticsUser;
            if ($logisticsUser) {
                if ($logisticsUser->status === 'rejected') {
                    Auth::logout();
                    throw ValidationException::withMessages([
                        'email' => 'Your account has been rejected. Please contact support.',
                    ]);
                }

                if ($logisticsUser->status === 'suspended') {
                    Auth::logout();
                    throw ValidationException::withMessages([
                        'email' => 'Your account has been suspended. Please contact support.',
                    ]);
                }
            }

            $request->session()->regenerate();

            // Redirect based on status
            if (!$logisticsUser || $logisticsUser->status === 'pending') {
                return redirect()->route('logistics.dashboard');
            }

            return redirect()->intended(route('logistics.dashboard'));
        }

        throw ValidationException::withMessages([
            'email' => 'These credentials do not match our records.',
        ]);
    }

    /**
     * Logout
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('logistics.login')->with('success', 'You have been logged out successfully.');
    }
}
