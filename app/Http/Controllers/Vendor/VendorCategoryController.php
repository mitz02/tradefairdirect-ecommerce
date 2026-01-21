<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorCategory;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VendorCategoryController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        $categories = VendorCategory::where('vendor_id', $vendor->id)
            ->withCount('products')
            ->latest()
            ->get();
        
        return Inertia::render('vendor/products/CategoriesTags', [
            'categories' => $categories,
        ]);
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:vendor_categories,slug',
            'description' => 'nullable|string',
            'parent_id' => 'nullable|exists:vendor_categories,id',
        ]);

        $validated['vendor_id'] = $vendor->id;
        $validated['is_active'] = true;
        
        if (empty($validated['slug'])) {
            $validated['slug'] = \Str::slug($validated['name']);
        }

        $category = VendorCategory::create($validated);

        return back()->with('success', 'Category created successfully.');
    }

    public function update(Request $request, VendorCategory $vendorCategory)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor || $vendorCategory->vendor_id !== $vendor->id) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:vendor_categories,slug,' . $vendorCategory->id,
            'description' => 'nullable|string',
            'parent_id' => 'nullable|exists:vendor_categories,id',
            'is_active' => 'boolean',
        ]);

        if (empty($validated['slug'])) {
            $validated['slug'] = \Str::slug($validated['name']);
        }

        $vendorCategory->update($validated);

        return back()->with('success', 'Category updated successfully.');
    }

    public function destroy(VendorCategory $vendorCategory)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor || $vendorCategory->vendor_id !== $vendor->id) {
            abort(403);
        }

        // Check if category has products
        if ($vendorCategory->products()->count() > 0) {
            return back()->withErrors([
                'category' => 'Cannot delete category with associated products.'
            ]);
        }

        $vendorCategory->delete();

        return back()->with('success', 'Category deleted successfully.');
    }
}
