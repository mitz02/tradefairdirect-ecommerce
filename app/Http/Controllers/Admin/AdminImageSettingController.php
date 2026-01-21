<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminImageSetting;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminImageSettingController extends Controller
{
    public function index(): Response
    {
        $settings = AdminImageSetting::getSettings();
        
        return Inertia::render('admin/settings/ImageSettings', [
            'settings' => $settings,
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'size_unit' => 'required|in:kb,mb',
            'max_file_size' => 'required|numeric|min:0.1|max:100',
            'min_width' => 'required|integer|min:100|max:5000',
            'min_height' => 'required|integer|min:100|max:5000',
            'max_width' => 'required|integer|min:100|max:5000',
            'max_height' => 'required|integer|min:100|max:5000',
            'compression_quality' => 'required|numeric|min:1|max:100',
            'enable_compression' => 'boolean',
            'rejection_threshold_multiplier' => 'required|numeric|min:1|max:10',
        ]);

        // Ensure min dimensions are less than max dimensions
        if ($validated['min_width'] >= $validated['max_width']) {
            return back()->withErrors([
                'min_width' => 'Minimum width must be less than maximum width.'
            ]);
        }

        if ($validated['min_height'] >= $validated['max_height']) {
            return back()->withErrors([
                'min_height' => 'Minimum height must be less than maximum height.'
            ]);
        }

        $settings = AdminImageSetting::getSettings();
        $settings->update($validated);

        return back()->with('success', 'Product image settings updated successfully.');
    }
}
