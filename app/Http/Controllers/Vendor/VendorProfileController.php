<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class VendorProfileController extends Controller
{
    public function show(): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        return Inertia::render('vendor/Profile', [
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'address' => $user->address,
            ],
            'vendor' => [
                'store_name' => $vendor->store_name,
                'store_description' => $vendor->store_description,
                'store_logo' => $vendor->store_logo,
            ],
        ]);
    }

    public function update(Request $request)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'store_name' => 'required|string|max:255',
            'store_description' => 'nullable|string|max:1000',
            'store_logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);
        
        // Handle logo upload
        if ($request->hasFile('store_logo')) {
            // Delete old logo if exists
            if ($vendor->store_logo && Storage::disk('public')->exists($vendor->store_logo)) {
                Storage::disk('public')->delete($vendor->store_logo);
            }
            
            // Store new logo
            $logoPath = $request->file('store_logo')->store('vendors/logos', 'public');
            $validated['store_logo'] = $logoPath;
        } else {
            // If no new logo uploaded, keep existing one
            unset($validated['store_logo']);
        }
        
        // Update user information
        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
        ]);
        
        // Update vendor information
        $vendor->update([
            'store_name' => $validated['store_name'],
            'store_description' => $validated['store_description'] ?? null,
            'store_logo' => $validated['store_logo'] ?? $vendor->store_logo,
        ]);
        
        return redirect()->route('vendor.profile.show')
            ->with('success', 'Profile updated successfully!');
    }
}
