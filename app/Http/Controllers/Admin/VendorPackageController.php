<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VendorPackage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Str;

class VendorPackageController extends Controller
{
    public function index(): Response
    {
        $packages = VendorPackage::orderBy('sort_order')
            ->orderBy('monthly_price')
            ->paginate(15);

        return Inertia::render('admin/packages/Index', [
            'packages' => $packages,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/packages/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:vendor_packages,slug',
            'description' => 'nullable|string',
            'monthly_price' => 'required|numeric|min:0',
            'product_limit' => 'required|integer|min:1',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
            'features' => 'nullable|array',
        ]);

        // Auto-generate slug if not provided
        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
            // Ensure uniqueness
            $counter = 1;
            while (VendorPackage::where('slug', $validated['slug'])->exists()) {
                $validated['slug'] = Str::slug($validated['name']) . '-' . $counter;
                $counter++;
            }
        }

        $validated['is_active'] = $validated['is_active'] ?? true;
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        VendorPackage::create($validated);

        return redirect()->route('admin.packages.index')
            ->with('success', 'Package created successfully.');
    }

    public function edit(VendorPackage $package): Response
    {
        return Inertia::render('admin/packages/Edit', [
            'package' => $package,
        ]);
    }

    public function update(Request $request, VendorPackage $package)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:vendor_packages,slug,' . $package->id,
            'description' => 'nullable|string',
            'monthly_price' => 'required|numeric|min:0',
            'product_limit' => 'required|integer|min:1',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
            'features' => 'nullable|array',
        ]);

        // Auto-generate slug if not provided
        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
            // Ensure uniqueness
            $counter = 1;
            while (VendorPackage::where('slug', $validated['slug'])->where('id', '!=', $package->id)->exists()) {
                $validated['slug'] = Str::slug($validated['name']) . '-' . $counter;
                $counter++;
            }
        }

        $validated['is_active'] = $validated['is_active'] ?? true;
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        $package->update($validated);

        return redirect()->route('admin.packages.index')
            ->with('success', 'Package updated successfully.');
    }

    public function destroy(VendorPackage $package)
    {
        // Check if package has active subscriptions
        $activeSubscriptions = $package->activeSubscriptions()->count();
        
        if ($activeSubscriptions > 0) {
            return back()->withErrors(['package' => "Cannot delete package with {$activeSubscriptions} active subscription(s). Please cancel or transfer subscriptions first."]);
        }

        $package->delete();

        return redirect()->route('admin.packages.index')
            ->with('success', 'Package deleted successfully.');
    }
}
