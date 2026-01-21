<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Services\Vendor\VendorRegistrationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class VendorAuthController extends Controller
{
    protected VendorRegistrationService $registrationService;

    public function __construct(VendorRegistrationService $registrationService)
    {
        $this->registrationService = $registrationService;
    }

    /**
     * Show the vendor login form
     */
    public function showLoginForm(): Response
    {
        return Inertia::render('vendor/auth/VendorLogin');
    }

    /**
     * Handle vendor login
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

        // Attempt to authenticate
        if (Auth::attempt($credentials, $remember)) {
            $user = Auth::user();

            // Check if user is a vendor
            if ($user->role !== 'vendor') {
                Auth::logout();
                throw ValidationException::withMessages([
                    'email' => 'These credentials do not match our records for vendor accounts.',
                ]);
            }

            $request->session()->regenerate();

            return redirect()->intended(route('vendor.dashboard'));
        }

        throw ValidationException::withMessages([
            'email' => 'These credentials do not match our records.',
        ]);
    }

    /**
     * Show the vendor registration form
     */
    public function showRegistrationForm(): Response
    {
        return Inertia::render('vendor/auth/VendorRegister');
    }

    /**
     * Handle vendor registration
     */
    public function register(Request $request)
    
    {
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'phone' => 'nullable|string|max:20',
            'store_name' => 'required|string|max:255',
            'store_description' => 'nullable|string',
        ]);

        try {
            // Register the vendor using the service
            $user = $this->registrationService->register([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'phone' => $validated['phone'] ?? null,
                'store_name' => $validated['store_name'],
                'store_description' => $validated['store_description'] ?? null,
            ]);

            // Automatically log in the vendor after registration
            Auth::login($user);

            $request->session()->regenerate();

            return redirect()->route('vendor.dashboard')->with('success', 'Registration successful! Welcome to your vendor dashboard.');
        } catch (\Illuminate\Database\QueryException $e) {
            \Log::error('Vendor registration database error: ' . $e->getMessage());
            return back()->withErrors([
                'email' => 'Registration failed due to a database error. Please try again or contact support.',
            ])->withInput();
        } catch (\Exception $e) {
            \Log::error('Vendor registration error: ' . $e->getMessage());
            return back()->withErrors([
                'email' => 'Registration failed. ' . ($e->getMessage() ?: 'Please try again.'),
            ])->withInput();
        }
    }

    /**
     * Handle vendor logout
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('vendor.login')->with('success', 'You have been logged out successfully.');
    }
}

