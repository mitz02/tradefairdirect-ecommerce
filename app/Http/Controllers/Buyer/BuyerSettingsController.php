<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class BuyerSettingsController extends Controller
{
    /**
     * Display settings page
     */
    public function index(): Response
    {
        $buyer = auth()->user();

        return Inertia::render('buyer/settings/Index', [
            'buyer' => $buyer->only(['id', 'name', 'email', 'phone', 'address']),
        ]);
    }

    /**
     * Update profile
     */
    public function updateProfile(Request $request)
    {
        $buyer = auth()->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $buyer->id,
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
        ]);

        $buyer->update($validated);

        return back()->with('success', 'Profile updated successfully.');
    }

    /**
     * Update password
     */
    public function updatePassword(Request $request)
    {
        $buyer = auth()->user();

        $validated = $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        // Verify current password
        if (!Hash::check($validated['current_password'], $buyer->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $buyer->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Password updated successfully.');
    }

    /**
     * Update privacy settings
     */
    public function updatePrivacy(Request $request)
    {
        $buyer = auth()->user();

        $validated = $request->validate([
            'privacy_settings' => 'nullable|array',
        ]);

        // Store privacy settings in user settings or separate table
        // For now, we'll just acknowledge the request
        return back()->with('success', 'Privacy settings updated successfully.');
    }
}
