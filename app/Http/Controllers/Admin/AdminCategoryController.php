<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AdminCategoryController extends Controller
{
    /**
     * Display a listing of categories
     */
    public function index(Request $request): Response
    {
        $admin = auth('admin')->user();
        
        // Only super admin and admin can manage categories
        if (!in_array($admin->role, ['super_admin', 'admin'])) {
            abort(403, 'Only super admin and admin can manage categories.');
        }

        // Get all parent categories with their children
        $parentCategoriesQuery = ProductCategory::whereNull('parent_id')
            ->with(['children' => function ($query) {
                $query->withCount('products')->orderBy('name');
            }])
            ->withCount('products')
            ->orderBy('name');

        // Search
        if ($request->has('search') && $request->search) {
            $searchTerm = $request->search;
            $parentCategoriesQuery->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', '%' . $searchTerm . '%')
                  ->orWhere('description', 'like', '%' . $searchTerm . '%')
                  ->orWhereHas('children', function ($childQuery) use ($searchTerm) {
                      $childQuery->where('name', 'like', '%' . $searchTerm . '%')
                                 ->orWhere('description', 'like', '%' . $searchTerm . '%');
                  });
            });
        }

        // Filter by active status
        if ($request->has('is_active') && $request->is_active !== '') {
            $parentCategoriesQuery->where('is_active', $request->is_active);
        }

        $parentCategories = $parentCategoriesQuery->get();

        // Get all parent categories for filter dropdown
        $allParentCategories = ProductCategory::whereNull('parent_id')
            ->where('is_active', true)
            ->get();

        return Inertia::render('admin/categories/Index', [
            'parentCategories' => $parentCategories,
            'allParentCategories' => $allParentCategories,
            'filters' => $request->only(['search', 'is_active']),
        ]);
    }

    /**
     * Show the form for creating a new category
     */
    public function create(): Response
    {
        $admin = auth('admin')->user();
        
        if (!in_array($admin->role, ['super_admin', 'admin'])) {
            abort(403, 'Only super admin and admin can create categories.');
        }

        $parentCategories = ProductCategory::whereNull('parent_id')
            ->where('is_active', true)
            ->get();

        return Inertia::render('admin/categories/Create', [
            'parentCategories' => $parentCategories,
        ]);
    }

    /**
     * Store a newly created category
     */
    public function store(Request $request)
    {
        $admin = auth('admin')->user();
        
        if (!in_array($admin->role, ['super_admin', 'admin'])) {
            abort(403, 'Only super admin and admin can create categories.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:product_categories,slug',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120', // 5MB max
            'icon' => 'nullable|string|max:100',
            'parent_id' => 'nullable|exists:product_categories,id',
            'is_active' => 'boolean',
        ]);

        // Icon is required only for parent categories (not subcategories)
        if (empty($validated['parent_id']) && empty($validated['icon'])) {
            return back()->withErrors([
                'icon' => 'Icon is required for parent categories.'
            ]);
        }

        // Only validate and store image for parent categories (not subcategories)
        if ($request->hasFile('image')) {
            // Check if this is a parent category (no parent_id)
            if (isset($validated['parent_id']) && $validated['parent_id'] !== null) {
                // This is a subcategory, don't allow image upload
                return back()->withErrors([
                    'image' => 'Image upload is only available for parent categories. Subcategories do not require images.'
                ]);
            }

            $image = $request->file('image');
            $imageInfo = getimagesize($image->getPathname());
            $width = $imageInfo[0];
            $height = $imageInfo[1];

            // Category image dimensions: approximately 800x600px (with threshold)
            // Accept width: 600-1000px, height: 400-800px
            $minWidth = 600;
            $maxWidth = 1000;
            $minHeight = 400;
            $maxHeight = 800;

            if ($width < $minWidth || $width > $maxWidth || $height < $minHeight || $height > $maxHeight) {
                return back()->withErrors([
                    'image' => "Category image dimensions must be between {$minWidth}x{$minHeight}px and {$maxWidth}x{$maxHeight}px. Your image is {$width}x{$height}px."
                ]);
            }

            // Store image
            $imagePath = $request->file('image')->store('categories', 'public');
            $validated['image'] = $imagePath;
        }

        // Generate slug if not provided
        if (empty($validated['slug'])) {
            $baseSlug = Str::slug($validated['name']);
            $slug = $baseSlug;
            $counter = 1;
            
            while (ProductCategory::where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . $counter;
                $counter++;
            }
            
            $validated['slug'] = $slug;
        }

        $validated['created_by'] = $admin->id;
        $validated['is_active'] = $validated['is_active'] ?? true;
        
        // Convert parent_id to integer or null
        if (isset($validated['parent_id']) && $validated['parent_id'] !== '') {
            $validated['parent_id'] = (int) $validated['parent_id'];
        } else {
            $validated['parent_id'] = null;
            // Ensure icon is set for parent categories
            if (empty($validated['icon'])) {
                return back()->withErrors([
                    'icon' => 'Icon is required for parent categories.'
                ]);
            }
        }

        ProductCategory::create($validated);

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category created successfully.');
    }

    /**
     * Display the specified category
     */
    public function show(ProductCategory $category): Response
    {
        $admin = auth('admin')->user();
        
        if (!in_array($admin->role, ['super_admin', 'admin'])) {
            abort(403, 'Only super admin and admin can view categories.');
        }

        $category->load(['parent', 'children', 'createdBy', 'products.product.vendor']);

        $productsInCategory = $category->products->map(function ($vp) {
            $p = $vp->product;
            return [
                'id' => $vp->id,
                'product_id' => $p->id,
                'product_name' => $p->name,
                'product_slug' => $p->slug,
                'vendor_name' => $p->vendor->store_name ?? 'N/A',
            ];
        })->values()->toArray();

        return Inertia::render('admin/categories/Show', [
            'category' => $category,
            'productsInCategory' => $productsInCategory,
        ]);
    }

    /**
     * Add products to category (general settings)
     */
    public function addProducts(Request $request, ProductCategory $category)
    {
        $admin = auth('admin')->user();
        if (!in_array($admin->role, ['super_admin', 'admin'])) {
            abort(403, 'Only super admin and admin can manage category products.');
        }

        $validated = $request->validate([
            'product_ids' => 'required|array',
            'product_ids.*' => 'required|integer|exists:vendor_products,id',
        ]);

        $added = 0;
        foreach ($validated['product_ids'] as $productId) {
            $product = \App\Models\VendorProduct::with('vendor')->find($productId);
            if (!$product || !$product->vendor) {
                continue;
            }
            $exists = \App\Models\VendorProductCategory::where('category_id', $category->id)
                ->where('product_id', $productId)
                ->exists();
            if (!$exists) {
                \App\Models\VendorProductCategory::create([
                    'vendor_id' => $product->vendor->id,
                    'product_id' => $product->id,
                    'category_id' => $category->id,
                ]);
                $added++;
            }
        }

        return redirect()->route('admin.categories.show', $category)
            ->with('success', "{$added} product(s) added to category.");
    }

    /**
     * Remove a product from category
     */
    public function removeProduct(ProductCategory $category, int $productId)
    {
        $admin = auth('admin')->user();
        if (!in_array($admin->role, ['super_admin', 'admin'])) {
            abort(403, 'Only super admin and admin can manage category products.');
        }

        \App\Models\VendorProductCategory::where('category_id', $category->id)
            ->where('product_id', $productId)
            ->delete();

        return redirect()->route('admin.categories.show', $category)
            ->with('success', 'Product removed from category.');
    }

    /**
     * Show form to add products to category
     */
    public function addProductsForm(Request $request, ProductCategory $category): Response
    {
        $admin = auth('admin')->user();
        if (!in_array($admin->role, ['super_admin', 'admin'])) {
            abort(403, 'Only super admin and admin can manage category products.');
        }

        $inCategory = \App\Models\VendorProductCategory::where('category_id', $category->id)
            ->pluck('product_id')
            ->toArray();

        $query = \App\Models\VendorProduct::with('vendor')
            ->where('approval_status', 'approved')
            ->whereNotIn('id', $inCategory);

        if ($request->filled('search')) {
            $q = $request->search;
            $query->where(function ($qry) use ($q) {
                $qry->where('name', 'like', '%' . $q . '%')
                    ->orWhere('sku', 'like', '%' . $q . '%')
                    ->orWhereHas('vendor', fn ($v) => $v->where('store_name', 'like', '%' . $q . '%'));
            });
        }

        $products = $query->orderBy('name')->paginate(20)->withQueryString();

        $availableProducts = $products->getCollection()->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'sku' => $p->sku,
            'vendor_name' => $p->vendor->store_name ?? 'N/A',
        ])->values()->toArray();

        return Inertia::render('admin/categories/AddProducts', [
            'category' => $category,
            'availableProducts' => [
                'data' => $availableProducts,
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
                'from' => $products->firstItem(),
                'to' => $products->lastItem(),
            ],
            'filters' => $request->only(['search']),
        ]);
    }

    /**
     * Show the form for editing the specified category
     */
    public function edit(ProductCategory $category): Response
    {
        $admin = auth('admin')->user();
        
        if (!in_array($admin->role, ['super_admin', 'admin'])) {
            abort(403, 'Only super admin and admin can edit categories.');
        }

        $parentCategories = ProductCategory::whereNull('parent_id')
            ->where('is_active', true)
            ->where('id', '!=', $category->id)
            ->get();

        return Inertia::render('admin/categories/Edit', [
            'category' => $category,
            'parentCategories' => $parentCategories,
        ]);
    }

    /**
     * Update the specified category
     */
    public function update(Request $request, ProductCategory $category)
    {
        $admin = auth('admin')->user();
        
        if (!in_array($admin->role, ['super_admin', 'admin'])) {
            abort(403, 'Only super admin and admin can update categories.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:product_categories,slug,' . $category->id,
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'icon' => 'nullable|string|max:100',
            'parent_id' => 'nullable|exists:product_categories,id|not_in:' . $category->id,
            'is_active' => 'boolean',
        ]);

        // Icon is required only for parent categories (not subcategories)
        $isParentCategory = !isset($validated['parent_id']) || $validated['parent_id'] === null || $validated['parent_id'] === '';
        if ($isParentCategory && empty($validated['icon'])) {
            return back()->withErrors([
                'icon' => 'Icon is required for parent categories.'
            ]);
        }

        // Only validate and store image for parent categories (not subcategories)
        if ($request->hasFile('image')) {
            // Check if this is a parent category (no parent_id)
            $isParentCategory = !isset($validated['parent_id']) || $validated['parent_id'] === null || $validated['parent_id'] === '';
            
            if (!$isParentCategory) {
                // This is a subcategory, don't allow image upload
                return back()->withErrors([
                    'image' => 'Image upload is only available for parent categories. Subcategories do not require images.'
                ]);
            }

            $image = $request->file('image');
            $imageInfo = getimagesize($image->getPathname());
            $width = $imageInfo[0];
            $height = $imageInfo[1];

            // Category image dimensions: approximately 800x600px (with threshold)
            $minWidth = 600;
            $maxWidth = 1000;
            $minHeight = 400;
            $maxHeight = 800;

            if ($width < $minWidth || $width > $maxWidth || $height < $minHeight || $height > $maxHeight) {
                return back()->withErrors([
                    'image' => "Category image dimensions must be between {$minWidth}x{$minHeight}px and {$maxWidth}x{$maxHeight}px. Your image is {$width}x{$height}px."
                ]);
            }

            // Delete old image
            if ($category->image && Storage::disk('public')->exists($category->image)) {
                Storage::disk('public')->delete($category->image);
            }

            // Store new image
            $imagePath = $request->file('image')->store('categories', 'public');
            $validated['image'] = $imagePath;
        }

        // Generate slug if not provided
        if (empty($validated['slug'])) {
            $baseSlug = Str::slug($validated['name']);
            $slug = $baseSlug;
            $counter = 1;
            
            while (ProductCategory::where('slug', $slug)->where('id', '!=', $category->id)->exists()) {
                $slug = $baseSlug . '-' . $counter;
                $counter++;
            }
            
            $validated['slug'] = $slug;
        }

        $validated['is_active'] = $validated['is_active'] ?? $category->is_active;
        
        // Convert parent_id to integer or null
        if (isset($validated['parent_id']) && $validated['parent_id'] !== '') {
            $validated['parent_id'] = (int) $validated['parent_id'];
        } else {
            $validated['parent_id'] = null;
        }

        $category->update($validated);

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category updated successfully.');
    }

    /**
     * Remove the specified category
     */
    public function destroy(ProductCategory $category)
    {
        $admin = auth('admin')->user();
        
        if (!in_array($admin->role, ['super_admin', 'admin'])) {
            abort(403, 'Only super admin and admin can delete categories.');
        }

        // Check if category has products
        if ($category->products()->count() > 0) {
            return back()->withErrors(['error' => 'Cannot delete category with associated products.']);
        }

        // Check if category has children
        if ($category->children()->count() > 0) {
            return back()->withErrors(['error' => 'Cannot delete category with subcategories. Please delete or move subcategories first.']);
        }

        // Delete image file
        if ($category->image && Storage::disk('public')->exists($category->image)) {
            Storage::disk('public')->delete($category->image);
        }

        $category->delete();

        return redirect()->route('admin.categories.index')
            ->with('success', 'Category deleted successfully.');
    }
}

