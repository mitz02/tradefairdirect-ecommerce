<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorProduct;
use App\Models\ProductCategory;
use App\Models\AdminSetting;
use App\Models\VendorProductVariation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VendorProductController extends Controller
{
    public function index(): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        $products = $vendor->products()
            ->with(['categories.category', 'tags', 'variations'])
            ->latest()
            ->paginate(15);

        // Ensure images are always arrays
        $products->getCollection()->transform(function ($product) {
            $product->images = is_array($product->images) ? $product->images : (empty($product->images) ? [] : [$product->images]);
            return $product;
        });

        return Inertia::render('vendor/Products', [
            'products' => $products,
        ]);
    }

    public function create()
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        // Get global categories created by admins with their subcategories
        $categories = \App\Models\ProductCategory::where('is_active', true)
            ->whereNull('parent_id') // Only parent categories
            ->with(['children' => function($query) {
                $query->where('is_active', true)
                      ->orderBy('name');
            }])
            ->withCount('products')
            ->orderBy('name')
            ->get();
        
        return Inertia::render('vendor/products/ProductFormPage', [
            'categories' => $categories,
        ]);
    }

    public function show(VendorProduct $vendorProduct): Response
{
  
    $user = auth()->user();
    $vendor = $user->vendor;
    
    if (!$vendor || $vendorProduct->vendor_id !== $vendor->id) {
        abort(403);
    }

    $vendorProduct->load(['categories.category', 'tags', 'variations', 'attributes']);

    return Inertia::render('vendor/products/ProductShow', [
        'product' => $vendorProduct,
    ]);
}

    public function store(Request $request)
    {
       
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }

        // Check subscription and product limit (only if subscription requirement is enabled)
        $subscriptionRequired = \App\Models\AdminSetting::getValue('admin_settings_features', ['enable_vendor_subscriptions' => false])['enable_vendor_subscriptions'] ?? false;
        
        if ($subscriptionRequired && !$vendor->canAddMoreProducts()) {
            $limit = $vendor->getProductLimit();
            $current = $vendor->getCurrentProductCount();
            
            if ($limit === 0) {
                return back()->withErrors(['subscription' => 'You need an active subscription to add products. Please subscribe to a package first.'])
                    ->withInput();
            } else {
                return back()->withErrors(['subscription' => "You have reached your product limit ({$current}/{$limit}). Please upgrade your subscription to add more products."])
                    ->withInput();
            }
        }
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'short_description' => 'nullable|string|max:500',
            'type' => 'required|in:simple,variable,virtual',
            'price' => 'required|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0',
            'stock_quantity' => ($request->type === 'variable' || $request->type === 'virtual') ? 'nullable|integer|min:0' : 'required|integer|min:0',
            'sku' => 'nullable|string|max:100',
            // Status is not set by vendor - always set to 'pending' for admin approval
            'featured' => 'boolean',
            'allow_reviews' => 'boolean',
            'meta_title' => 'nullable|string|max:60',
            'meta_description' => 'nullable|string|max:160',
            'images' => 'nullable|array',
            'images.*' => 'nullable|file|image|max:5120', // Allow file uploads in array format
            'categories' => 'nullable|array',
            'tags' => 'nullable|array',
            'attributes' => 'nullable|array',
            'variations' => 'nullable|array',
            // Weight and dimensions
            'weight' => 'nullable|numeric|min:0|required_if:delivery_calculation_method,weight',
            'weight_unit' => 'nullable|in:kg,g|required_with:weight',
            'length' => 'nullable|numeric|min:0|required_if:delivery_calculation_method,dimension',
            'width' => 'nullable|numeric|min:0|required_if:delivery_calculation_method,dimension',
            'height' => 'nullable|numeric|min:0|required_if:delivery_calculation_method,dimension',
            'dimension_unit' => 'nullable|in:cm,m,in|required_with:length',
            'delivery_calculation_method' => 'nullable|in:weight,dimension',
            // Digital product
            'is_digital' => 'boolean',
            'digital_file' => 'nullable|file|mimes:pdf,zip,rar,7z,doc,docx,mp3,mp4,avi,mov|max:102400', // 100MB max
            'download_limit' => 'nullable|integer|min:1',
        ]);
        
        $validated['sku'] = $this->generateUniqueSku();
        
        // Set stock_quantity to 0 for virtual/digital products
        if ($validated['type'] === 'virtual' || ($validated['is_digital'] ?? false)) {
            $validated['stock_quantity'] = 0;
        }

        // Handle digital file upload
        if ($request->hasFile('digital_file') && ($validated['is_digital'] ?? false)) {
            $file = $request->file('digital_file');
            $path = $file->store('digital_products', 'private');
            
            $validated['digital_file_path'] = $path;
            $validated['digital_file_name'] = $file->getClientOriginalName();
            $validated['digital_file_size'] = $file->getSize();
            $validated['digital_file_mime_type'] = $file->getMimeType();
        }

        // Set default weight_unit if not provided
        if (empty($validated['weight_unit']) && ($validated['type'] === 'simple' || $validated['type'] === 'variable')) {
            $validated['weight_unit'] = 'kg';
        }

         $validated['vendor_id'] = $vendor->id;
    
    if (empty($validated['vendor_id'])) {
        abort(400, 'Vendor ID is required');
    }

        
        if (empty($validated['slug'])) {
            $baseSlug = \Str::slug($validated['name']);
            $slug = $baseSlug;
            $counter = 1;
            
            // Ensure slug is unique
            while (VendorProduct::where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . $counter;
                $counter++;
            }
            
            $validated['slug'] = $slug;
        } else {
            // If slug is provided, ensure it's unique
            $baseSlug = $validated['slug'];
            $slug = $baseSlug;
            $counter = 1;
            
            while (VendorProduct::where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . $counter;
                $counter++;
            }
            
            $validated['slug'] = $slug;
        }

        // Set status and approval status to pending when vendor creates a product
        // Vendors cannot set status - it's always pending for admin approval
        $validated['status'] = 'pending';
        $validated['approval_status'] = 'pending';
        
        $product = VendorProduct::create($validated);

        // Handle images with new ImageService validation
        // Inertia with forceFormData sends files as arrays, need to check multiple formats
        $imageFiles = [];
        
        // Method 1: Check for file input format (images[] or images[0], images[1], etc.)
        if ($request->hasFile('images')) {
            $files = $request->file('images');
            if (is_array($files)) {
                $imageFiles = array_filter($files, function($file) {
                    return $file instanceof \Illuminate\Http\UploadedFile;
                });
            } elseif ($files instanceof \Illuminate\Http\UploadedFile) {
                $imageFiles = [$files];
            }
        }
        
        // Method 2: Check for array format in request data (when sent as array)
        if (empty($imageFiles) && $request->has('images')) {
            $imagesData = $request->input('images', []);
            if (is_array($imagesData)) {
                foreach ($imagesData as $image) {
                    if ($image instanceof \Illuminate\Http\UploadedFile) {
                        $imageFiles[] = $image;
                    }
                }
            }
        }
        
        // Method 3: Check all request files for image files (fallback)
        if (empty($imageFiles)) {
            $allFiles = $request->allFiles();
            foreach ($allFiles as $key => $file) {
                if (strpos($key, 'image') !== false || strpos($key, 'images') !== false) {
                    if ($file instanceof \Illuminate\Http\UploadedFile) {
                        $imageFiles[] = $file;
                    } elseif (is_array($file)) {
                        foreach ($file as $f) {
                            if ($f instanceof \Illuminate\Http\UploadedFile) {
                                $imageFiles[] = $f;
                            }
                        }
                    }
                }
            }
        }
        
        // Process uploaded images
        if (!empty($imageFiles)) {
            $imageService = app(\App\Services\ImageService::class);
            $imagePaths = [];
            
            foreach ($imageFiles as $image) {
                if ($image instanceof \Illuminate\Http\UploadedFile) {
                    try {
                        $uploaded = $imageService->upload($image, $vendor->id, $product->id);
                        $imagePaths[] = '/storage/' . $uploaded['paths']['original'];
                    } catch (\Exception $e) {
                        // Image validation failed, skip it
                        \Log::error('Image upload failed: ' . $e->getMessage(), [
                            'product_id' => $product->id,
                            'vendor_id' => $vendor->id,
                            'file_name' => $image->getClientOriginalName(),
                            'error' => $e->getMessage(),
                            'trace' => $e->getTraceAsString()
                        ]);
                        continue;
                    }
                } elseif (is_string($image) && !empty($image) && (strpos($image, '/storage/') === 0 || strpos($image, 'http') === 0)) {
                    // Keep existing image URL if it's a string
                    $imagePaths[] = $image;
                }
            }
            
            if (!empty($imagePaths)) {
                $product->update(['images' => $imagePaths]);
                \Log::info('Product images uploaded successfully', [
                    'product_id' => $product->id,
                    'vendor_id' => $vendor->id,
                    'image_count' => count($imagePaths),
                    'product_type' => $validated['type'] ?? 'unknown'
                ]);
            } else {
                \Log::warning('No valid images were uploaded after processing', [
                    'product_id' => $product->id,
                    'vendor_id' => $vendor->id,
                    'images_received' => count($imageFiles),
                    'product_type' => $validated['type'] ?? 'unknown'
                ]);
            }
        } else {
            \Log::warning('No images found in request', [
                'product_id' => $product->id,
                'vendor_id' => $vendor->id,
                'has_images_key' => $request->has('images'),
                'has_file_images' => $request->hasFile('images'),
                'all_files_keys' => array_keys($request->allFiles()),
                'request_keys' => array_keys($request->except(['_token', '_method'])),
                'product_type' => $validated['type'] ?? 'unknown'
            ]);
        }

        // Handle categories
        if ($request->has('categories') && is_array($request->categories)) {
            foreach ($request->categories as $categoryId) {
                \App\Models\VendorProductCategory::create([
                    'vendor_id' => $vendor->id,
                    'product_id' => $product->id,
                    'category_id' => $categoryId,
                ]);
            }
        }

        // Handle tags
        if ($request->has('tags') && is_array($request->tags)) {
            foreach ($request->tags as $tagName) {
                \App\Models\VendorProductTag::create([
                    'vendor_id' => $vendor->id,
                    'product_id' => $product->id,
                    'name' => $tagName,
                    'slug' => \Str::slug($tagName),
                ]);
            }
        }

        // Handle attributes
        if ($request->has('attributes') && is_array($request->attributes)) {
            foreach ($request->attributes as $attribute) {
                // Ensure options are properly formatted
                $options = $attribute['options'] ?? [];
                
                // If options are objects (for color/image), keep them as is
                // If options are strings (for select/text), keep them as strings
                $formattedOptions = [];
                foreach ($options as $option) {
                    if (is_array($option) || is_object($option)) {
                        // Object format (color/image swatches)
                        $formattedOptions[] = (array) $option;
                    } else {
                        // String format (select/text)
                        $formattedOptions[] = $option;
                    }
                }
                
                \App\Models\VendorProductAttribute::create([
                    'product_id' => $product->id,
                    'name' => $attribute['name'],
                    'type' => $attribute['type'] ?? 'select',
                    'options' => $formattedOptions,
                    'used_for_variations' => $attribute['used_for_variations'] ?? true,
                    'visible' => $attribute['visible'] ?? true,
                ]);
            }
        }

        // Handle variations
        if ($request->has('variations') && is_array($request->variations)) {
            $reservedSkus = [$validated['sku']];
            foreach ($request->variations as $variation) {
                $variationImage = null;
                
                // Handle variation image upload
                if (isset($variation['image']) && $variation['image'] instanceof \Illuminate\Http\UploadedFile) {
                    $path = $variation['image']->store('variation_images', 'public');
                    $variationImage = '/storage/' . $path;
                } elseif (isset($variation['image']) && is_string($variation['image']) && !empty($variation['image'])) {
                    // Keep existing image URL if it's a string
                    $variationImage = $variation['image'];
                }
                
                $variationSku = $this->generateUniqueSku($reservedSkus);
                $reservedSkus[] = $variationSku;

                \App\Models\VendorProductVariation::create([
                    'product_id' => $product->id,
                    'attributes' => $variation['attributes'] ?? [],
                    'price' => $variation['price'],
                    'sale_price' => $variation['sale_price'] ?? null,
                    'stock_quantity' => $variation['stock_quantity'] ?? 0,
                    'sku' => $variationSku,
                    'image' => $variationImage,
                    'status' => $variation['status'] ?? 'active',
                ]);
            }
        }

        // Create notification for admin about new product pending approval
        \App\Models\AdminNotification::create([
            'admin_id' => null, // For all admins
            'type' => 'product_pending',
            'title' => 'New Product Pending Approval',
            'message' => "Vendor {$vendor->store_name} created a new product '{$product->name}' that requires approval.",
            'link' => "/admin/products/{$product->id}",
            'is_read' => false,
        ]);

        return redirect()->route('vendor.products.index')
            ->with('success', 'Product created successfully.');
    }

    public function edit(VendorProduct $vendorProduct): Response
    {
   
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor || $vendorProduct->vendor_id !== $vendor->id) {
            abort(403);
        }

        $vendorProduct->load(['categories.category', 'tags', 'attributes', 'variations']);
        
        // Get global categories created by admins
        $categories = \App\Models\ProductCategory::where('is_active', true)
            ->withCount('products')
            ->orderBy('name')
            ->get();

        return Inertia::render('vendor/products/ProductFormPage', [
            'product' => $vendorProduct,
            'categories' => $categories,
        ]);
    }

    public function update(Request $request, VendorProduct $vendorProduct)
    {
        
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor || $vendorProduct->vendor_id !== $vendor->id) {
            abort(403);
        }

        // CRITICAL: When using FormData (forceFormData), Laravel might not parse it correctly
        // Ensure we can read all fields from the request
        $requestData = $request->all();
        
        // Get required fields - try multiple methods to ensure we get them
        $name = $request->input('name');
        $type = $request->input('type');
        $price = $request->input('price');
        
        // If fields are missing from input(), try all() method
        if (empty($name) && isset($requestData['name'])) {
            $name = $requestData['name'];
        }
        // For type, check if it's a valid product type (not just empty check)
        if ((empty($type) || !in_array($type, ['simple', 'variable', 'virtual'])) && isset($requestData['type']) && in_array($requestData['type'], ['simple', 'variable', 'virtual'])) {
            $type = $requestData['type'];
        }
        if (($price === null || $price === '') && isset($requestData['price'])) {
            $price = $requestData['price'];
        }
        
        // If still missing, try to get from POST directly (for FormData)
        if (empty($name) || (empty($type) || !in_array($type, ['simple', 'variable', 'virtual'])) || ($price === null && $price !== '0' && $price !== 0 && $price !== '')) {
            if (empty($name) && isset($_POST['name'])) {
                $name = $_POST['name'];
                $request->merge(['name' => $name]);
            }
            // For type, check if it's a valid product type
            if ((empty($type) || !in_array($type, ['simple', 'variable', 'virtual'])) && isset($_POST['type']) && in_array($_POST['type'], ['simple', 'variable', 'virtual'])) {
                $type = $_POST['type'];
                $request->merge(['type' => $type]);
            } elseif (empty($type) || !in_array($type, ['simple', 'variable', 'virtual'])) {
                // Fallback to existing product type only if current type is invalid
                $type = $vendorProduct->type ?? 'simple';
                $request->merge(['type' => $type]);
            }
            if (($price === null || $price === '') && isset($_POST['price'])) {
                $price = $_POST['price'];
                $request->merge(['price' => $price]);
            }
        }
        
        // Final validation check - ensure type is valid
        if (empty($name) || empty($type) || !in_array($type, ['simple', 'variable', 'virtual']) || ($price === null && $price !== '0' && $price !== 0 && $price !== '')) {
            \Log::error('Missing required fields in product update', [
                'name' => $name,
                'type' => $type,
                'price' => $price,
                'all_data' => $requestData,
                'all_keys' => array_keys($requestData),
                'post_data' => $_POST ?? [],
                'request_method' => $request->method(),
                'content_type' => $request->header('Content-Type'),
            ]);
            
            $errors = [];
            if (empty($name)) $errors['name'] = 'The name field is required.';
            if (empty($type)) $errors['type'] = 'The type field is required.';
            if ($price === null && $price !== '0' && $price !== 0 && $price !== '') $errors['price'] = 'The price field is required.';
            
            return back()->withErrors($errors)->withInput();
        }
        
        // Get product type for validation rules
        $productType = $type ?? $vendorProduct->type ?? 'simple';
        
        // Prepare validation rules based on product type
        $stockQuantityRule = ($productType === 'variable' || $productType === 'virtual') 
            ? 'nullable|integer|min:0' 
            : 'required|integer|min:0';
        
        $skuRule = 'nullable|string|max:100';
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:vendor_products,slug,' . $vendorProduct->id,
            'description' => 'nullable|string',
            'short_description' => 'nullable|string|max:500',
            'type' => 'required|in:simple,variable,virtual',
            'price' => 'required|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0',
            'stock_quantity' => $stockQuantityRule,
            'sku' => $skuRule,
            // Status is not set by vendor - always set to 'pending' for admin approval
            'featured' => 'boolean',
            'allow_reviews' => 'boolean',
            // Weight and dimensions
            // Weight is required for simple and variable products
            'weight' => ($request->type === 'simple' || $request->type === 'variable') ? 'required|numeric|min:0' : 'nullable|numeric|min:0',
            'weight_unit' => ($request->type === 'simple' || $request->type === 'variable') ? 'required|in:kg,g' : 'nullable|in:kg,g',
            // Dimensions are optional for all products
            'length' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'height' => 'nullable|numeric|min:0',
            'dimension_unit' => 'nullable|in:cm,m,in',
            // Digital product
            'is_digital' => 'boolean',
            'digital_file' => 'nullable|file|mimes:pdf,zip,rar,7z,doc,docx,mp3,mp4,avi,mov|max:102400',
            'download_limit' => 'nullable|integer|min:1',
            'meta_title' => 'nullable|string|max:60',
            'meta_description' => 'nullable|string|max:160',
            'categories' => 'nullable|array',
            'tags' => 'nullable|array',
            'attributes' => 'nullable|array',
            'variations' => 'nullable|array',
        ]);
        
        // Convert empty strings to null for nullable fields (FormData sends empty strings)
        if (($validated['type'] === 'variable' || $validated['type'] === 'virtual')) {
            // For virtual/variable products, SKU is optional
            if (isset($validated['sku']) && $validated['sku'] === '') {
                $validated['sku'] = null;
            }
            // For virtual/variable products, stock_quantity is optional
            if (isset($validated['stock_quantity']) && $validated['stock_quantity'] === '') {
                $validated['stock_quantity'] = null;
            }
        }
        
        $validated['sku'] = $vendorProduct->sku ?: $this->generateUniqueSku();
        
        // Ensure stock_quantity is set for variable products (default to 0)
        if ($validated['type'] === 'variable' && !isset($validated['stock_quantity'])) {
            $validated['stock_quantity'] = 0;
        }
        
        // Set stock_quantity to 0 for virtual/digital products
        if ($validated['type'] === 'virtual' || ($validated['is_digital'] ?? false)) {
            $validated['stock_quantity'] = 0;
        }

        // Handle digital file upload
        if ($request->hasFile('digital_file') && ($validated['is_digital'] ?? false)) {
            // Delete old file if exists
            if ($vendorProduct->digital_file_path) {
                \Storage::disk('private')->delete($vendorProduct->digital_file_path);
            }
            
            $file = $request->file('digital_file');
            $path = $file->store('digital_products', 'private');
            
            $validated['digital_file_path'] = $path;
            $validated['digital_file_name'] = $file->getClientOriginalName();
            $validated['digital_file_size'] = $file->getSize();
            $validated['digital_file_mime_type'] = $file->getMimeType();
        }

        // Set default delivery calculation method
        if (empty($validated['delivery_calculation_method'])) {
            $validated['delivery_calculation_method'] = 'weight';
        }
        
        // Set status and approval status to pending when vendor updates a product
        // Vendors cannot set status - it's always pending for admin approval
        $validated['status'] = 'pending';
        $validated['approval_status'] = 'pending';
        $validated['rejection_reason'] = null;
        
        // Ensure numeric values are properly cast
        $validated['price'] = (float) $validated['price'];
        if (isset($validated['sale_price']) && $validated['sale_price'] !== null) {
            $validated['sale_price'] = (float) $validated['sale_price'];
        }
        $validated['stock_quantity'] = (int) ($validated['stock_quantity'] ?? 0);
        
        // Ensure boolean values are properly cast
        $validated['featured'] = isset($validated['featured']) ? (bool) $validated['featured'] : false;
        $validated['allow_reviews'] = isset($validated['allow_reviews']) ? (bool) $validated['allow_reviews'] : true;

        // Ensure type is explicitly set and valid
        if (!isset($validated['type']) || !in_array($validated['type'], ['simple', 'variable', 'virtual'])) {
            $validated['type'] = $vendorProduct->type ?? 'simple';
        }

        // Log the update data for debugging
        \Log::info('Updating product', [
            'product_id' => $vendorProduct->id,
            'type' => $validated['type'],
            'name' => $validated['name'],
            'has_images' => isset($validated['images']),
        ]);

        // Remove images from validated - handle separately
        unset($validated['images']);

        // Update product (without images)
        $vendorProduct->update($validated);

        // Handle images - SIMPLE AND CLEAN
        $finalImages = [];
        
        // 1. Get existing images from request (sent as JSON string)
        if ($request->has('existing_images')) {
            $existingJson = $request->input('existing_images');
            if (!empty($existingJson)) {
                $existing = json_decode($existingJson, true);
                if (is_array($existing)) {
                    foreach ($existing as $url) {
                        if (is_string($url) && !empty($url)) {
                            $finalImages[] = $url;
                        }
                    }
                }
            }
        }
        
        // 2. Process new file uploads
        if ($request->hasFile('images')) {
            $imageService = app(\App\Services\ImageService::class);
            $files = $request->file('images');
            
            // Handle both array and single file
            $uploadedFiles = is_array($files) ? $files : [$files];
            
            foreach ($uploadedFiles as $file) {
                if ($file instanceof \Illuminate\Http\UploadedFile) {
                    try {
                        $uploaded = $imageService->upload($file, $vendor->id, $vendorProduct->id);
                        $finalImages[] = '/storage/' . $uploaded['paths']['original'];
                    } catch (\Exception $e) {
                        \Log::error('Image upload failed', [
                            'error' => $e->getMessage(),
                            'file' => $file->getClientOriginalName()
                        ]);
                    }
                }
            }
        }
        
        // 3. Update images if we have any
        if (!empty($finalImages)) {
            $vendorProduct->update(['images' => array_values($finalImages)]);
        }

        // Update categories
        if ($request->has('categories')) {
            $vendorProduct->categories()->delete();
            if (is_array($request->categories)) {
                foreach ($request->categories as $categoryId) {
                    \App\Models\VendorProductCategory::create([
                        'vendor_id' => $vendor->id,
                        'product_id' => $vendorProduct->id,
                        'category_id' => $categoryId,
                    ]);
                }
            }
        }

        // Update tags
        if ($request->has('tags')) {
            $vendorProduct->tags()->delete();
            if (is_array($request->tags)) {
                foreach ($request->tags as $tagName) {
                    \App\Models\VendorProductTag::create([
                        'vendor_id' => $vendor->id,
                        'product_id' => $vendorProduct->id,
                        'name' => $tagName,
                        'slug' => \Str::slug($tagName),
                    ]);
                }
            }
        }

        // Update attributes
        if ($request->has('attributes')) {
            $vendorProduct->attributes()->delete();
            if (is_array($request->attributes)) {
                foreach ($request->attributes as $attribute) {
                    // Ensure options are properly formatted
                    $options = $attribute['options'] ?? [];
                    
                    // If options are objects (for color/image), keep them as is
                    // If options are strings (for select/text), keep them as strings
                    $formattedOptions = [];
                    foreach ($options as $option) {
                        if (is_array($option) || is_object($option)) {
                            // Object format (color/image swatches)
                            $formattedOptions[] = (array) $option;
                        } else {
                            // String format (select/text)
                            $formattedOptions[] = $option;
                        }
                    }
                    
                    \App\Models\VendorProductAttribute::create([
                        'product_id' => $vendorProduct->id,
                        'name' => $attribute['name'],
                        'type' => $attribute['type'] ?? 'select',
                        'options' => $formattedOptions,
                        'used_for_variations' => $attribute['used_for_variations'] ?? true,
                        'visible' => $attribute['visible'] ?? true,
                    ]);
                }
            }
        }

        // Update variations
        if ($request->has('variations')) {
            $vendorProduct->variations()->delete();
            if (is_array($request->variations)) {
                $reservedSkus = [$validated['sku']];
                foreach ($request->variations as $variation) {
                    $variationImage = null;
                    
                    // Handle variation image upload
                    if (isset($variation['image']) && $variation['image'] instanceof \Illuminate\Http\UploadedFile) {
                        $path = $variation['image']->store('variation_images', 'public');
                        $variationImage = '/storage/' . $path;
                    } elseif (isset($variation['image']) && is_string($variation['image']) && !empty($variation['image'])) {
                        // Keep existing image URL if it's a string
                        $variationImage = $variation['image'];
                    }
                    
                    $variationSku = $this->generateUniqueSku($reservedSkus);
                    $reservedSkus[] = $variationSku;

                    \App\Models\VendorProductVariation::create([
                        'product_id' => $vendorProduct->id,
                        'attributes' => $variation['attributes'] ?? [],
                        'price' => $variation['price'],
                        'sale_price' => $variation['sale_price'] ?? null,
                        'stock_quantity' => $variation['stock_quantity'] ?? 0,
                        'sku' => $variationSku,
                        'image' => $variationImage,
                        'status' => $variation['status'] ?? 'active',
                    ]);
                }
            }
        }

        // Create notification for admin about product updated and pending approval
        \App\Models\AdminNotification::create([
            'admin_id' => null, // For all admins
            'type' => 'product_pending',
            'title' => 'Product Updated - Pending Approval',
            'message' => "Vendor {$vendor->store_name} updated product '{$vendorProduct->name}' that requires re-approval.",
            'link' => "/admin/products/{$vendorProduct->id}",
            'is_read' => false,
        ]);

        return redirect()->route('vendor.products.index')
            ->with('success', 'Product updated successfully. It will be reviewed by admin before going live.');
    }

    public function destroy(VendorProduct $vendorProduct)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor || $vendorProduct->vendor_id !== $vendor->id) {
            abort(403);
        }

        // Delete related records
        $vendorProduct->categories()->delete();
        $vendorProduct->tags()->delete();
        $vendorProduct->attributes()->delete();
        $vendorProduct->variations()->delete();
        
        $vendorProduct->delete();

        return redirect()->route('vendor.products.index')
            ->with('success', 'Product deleted successfully.');
    }

    public function export(Request $request)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        $format = $request->input('format', 'csv');
        
        // Get products with relationships
        $products = $vendor->products()
            ->with(['categories.category', 'tags'])
            ->orderBy('created_at', 'desc')
            ->get();
        
        // Log export attempt
        \Log::info('Product export initiated', [
            'vendor_id' => $vendor->id,
            'format' => $format,
            'product_count' => $products->count()
        ]);
        
        if ($products->isEmpty()) {
            return back()->withErrors(['export' => 'No products found to export.']);
        }
        
        if ($format === 'csv') {
            $filename = 'products_export_' . date('Y-m-d_His') . '.csv';
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
                'Pragma' => 'public',
            ];
            
            // Add BOM for UTF-8 to ensure Excel displays correctly
            $callback = function() use ($products) {
                $file = fopen('php://output', 'w');
                
                // Add UTF-8 BOM for Excel compatibility
                fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
                
                // Headers
                fputcsv($file, [
                    'Name',
                    'SKU',
                    'Type',
                    'Price',
                    'Sale Price',
                    'Stock Quantity',
                    'Status',
                    'Approval Status',
                    'Short Description',
                    'Description',
                    'Categories (comma-separated)',
                    'Tags (comma-separated)',
                    'Featured (yes/no)',
                    'Allow Reviews (yes/no)',
                    'Meta Title',
                    'Meta Description',
                    'Images (comma-separated URLs)',
                ], ',', '"');
                
                foreach ($products as $product) {
                    // Get categories
                    $categories = '';
                    if ($product->categories && $product->categories->isNotEmpty()) {
                        $categoryNames = $product->categories->map(function($cat) {
                        return $cat->category->name ?? '';
                        })->filter()->values();
                        $categories = $categoryNames->implode(', ');
                    }
                    
                    // Get tags
                    $tags = '';
                    if ($product->tags && $product->tags->isNotEmpty()) {
                        $tags = $product->tags->pluck('name')->filter()->implode(', ');
                    }
                    
                    // Get images - handle both array and string formats
                    $images = '';
                    if ($product->images) {
                        if (is_array($product->images)) {
                            $imageArray = array_filter($product->images, function($img) {
                                return !empty($img) && is_string($img);
                            });
                            $images = implode(', ', $imageArray);
                        } elseif (is_string($product->images)) {
                            $images = $product->images;
                        }
                    }
                    
                    // Clean description - remove HTML tags and newlines
                    $description = '';
                    if ($product->description) {
                        $description = strip_tags($product->description);
                        $description = str_replace(["\r\n", "\r", "\n"], ' ', $description);
                        $description = preg_replace('/\s+/', ' ', $description);
                        $description = trim($description);
                    }
                    
                    // Clean short description
                    $shortDescription = '';
                    if ($product->short_description) {
                        $shortDescription = strip_tags($product->short_description);
                        $shortDescription = str_replace(["\r\n", "\r", "\n"], ' ', $shortDescription);
                        $shortDescription = preg_replace('/\s+/', ' ', $shortDescription);
                        $shortDescription = trim($shortDescription);
                    }
                    
                    fputcsv($file, [
                        $product->name ?? '',
                        $product->sku ?? '',
                        $product->type ?? 'simple',
                        number_format($product->price ?? 0, 2, '.', ''),
                        $product->sale_price ? number_format($product->sale_price, 2, '.', '') : '',
                        $product->stock_quantity ?? 0,
                        $product->status ?? 'draft',
                        $product->approval_status ?? 'pending',
                        $shortDescription,
                        $description,
                        $categories,
                        $tags,
                        $product->featured ? 'yes' : 'no',
                        $product->allow_reviews ? 'yes' : 'no',
                        $product->meta_title ?? '',
                        $product->meta_description ?? '',
                        $images,
                    ], ',', '"');
                }
                
                fclose($file);
            };
            
            return response()->stream($callback, 200, $headers);
            
        } elseif ($format === 'json') {
            $productsData = $products->map(function($product) {
                // Get categories
                $categoryNames = [];
                if ($product->categories && $product->categories->isNotEmpty()) {
                    $categoryNames = $product->categories->map(function($cat) {
                        return $cat->category->name ?? '';
                    })->filter()->values()->toArray();
                }
                
                // Get tags
                $tagNames = [];
                if ($product->tags && $product->tags->isNotEmpty()) {
                    $tagNames = $product->tags->pluck('name')->filter()->values()->toArray();
                }
                
                // Get images
                $imageArray = [];
                if ($product->images) {
                    if (is_array($product->images)) {
                        $imageArray = array_filter($product->images, function($img) {
                            return !empty($img) && is_string($img);
                        });
                        $imageArray = array_values($imageArray);
                    } elseif (is_string($product->images)) {
                        $imageArray = [$product->images];
                    }
                }
                
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'type' => $product->type,
                    'price' => (float) ($product->price ?? 0),
                    'sale_price' => $product->sale_price ? (float) $product->sale_price : null,
                    'stock_quantity' => (int) ($product->stock_quantity ?? 0),
                    'status' => $product->status,
                    'approval_status' => $product->approval_status,
                    'short_description' => $product->short_description,
                    'description' => $product->description,
                    'categories' => $categoryNames,
                    'tags' => $tagNames,
                    'featured' => (bool) $product->featured,
                    'allow_reviews' => (bool) $product->allow_reviews,
                    'meta_title' => $product->meta_title,
                    'meta_description' => $product->meta_description,
                    'images' => $imageArray,
                    'created_at' => $product->created_at?->toISOString(),
                    'updated_at' => $product->updated_at?->toISOString(),
                ];
            });
            
            $filename = 'products_export_' . date('Y-m-d_His') . '.json';
            
            return response()->json($productsData, 200, [
                'Content-Type' => 'application/json; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
                'Pragma' => 'public',
            ]);
        }
        
        return back()->withErrors(['format' => 'Unsupported export format. Supported formats: csv, json']);
    }

    public function import(Request $request)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:10240',
        ]);
        
        $file = $request->file('file');
        $extension = $file->getClientOriginalExtension();
        $imported = 0;
        $updated = 0;
        $errors = [];
        
        try {
            if (in_array($extension, ['csv', 'txt'])) {
                $data = $this->parseCsv($file);
            } elseif (in_array($extension, ['xlsx', 'xls'])) {
                return back()->withErrors(['file' => 'Excel import is not yet supported. Please use CSV format.']);
            } else {
                return back()->withErrors(['file' => 'Unsupported file format. Please use CSV.']);
            }
            
            if (empty($data)) {
                return back()->withErrors(['file' => 'The file appears to be empty or invalid.']);
            }
            
            // Get header row
            $headers = array_shift($data);
            $headers = array_map('trim', $headers);
            
            // Validate that we have headers
            if (empty($headers) || count($headers) < 1) {
                return back()->withErrors(['file' => 'The file does not contain valid headers.']);
            }
            
            // Check if we have data rows
            if (empty($data) || count($data) < 1) {
                return back()->withErrors(['file' => 'The file contains headers but no data rows.']);
            }
            
            // Validate that we have headers
            if (empty($headers) || count($headers) < 1) {
                return back()->withErrors(['file' => 'The file does not contain valid headers.']);
            }
            
            // Check if we have data rows
            if (empty($data) || count($data) < 1) {
                return back()->withErrors(['file' => 'The file contains headers but no data rows.']);
            }
            
            // Normalize headers (case-insensitive, handle spaces)
            $normalizedHeaders = [];
            foreach ($headers as $index => $header) {
                $normalized = strtolower(trim($header));
                $normalizedHeaders[$normalized] = $index;
            }
            
            // Required fields mapping
            $requiredFields = ['name'];
            $fieldMapping = [
                'name' => ['name'],
                'sku' => ['sku'],
                'type' => ['type'],
                'price' => ['price'],
                'sale_price' => ['sale price', 'saleprice'],
                'stock_quantity' => ['stock quantity', 'stock', 'stock_quantity'],
                'status' => ['status'],
                'short_description' => ['short description', 'short_description'],
                'description' => ['description'],
                'categories' => ['categories', 'category'],
                'tags' => ['tags', 'tag'],
                'featured' => ['featured'],
                'allow_reviews' => ['allow reviews', 'allow_reviews'],
                'meta_title' => ['meta title', 'meta_title'],
                'meta_description' => ['meta description', 'meta_description'],
                'images' => ['images', 'image'],
            ];
            
            // Map headers to field names
            $columnMap = [];
            foreach ($fieldMapping as $field => $possibleHeaders) {
                foreach ($possibleHeaders as $possibleHeader) {
                    if (isset($normalizedHeaders[strtolower($possibleHeader)])) {
                        $columnMap[$field] = $normalizedHeaders[strtolower($possibleHeader)];
                        break;
                    }
                }
            }
            
            // Debug: Log header mapping
            \Log::info('CSV Import - Headers found:', ['headers' => $headers, 'columnMap' => $columnMap, 'rowCount' => count($data)]);
            
            // Process each row
            foreach ($data as $rowIndex => $row) {
                $rowNumber = $rowIndex + 2; // +2 because header is row 1, and array is 0-indexed
                
                // Skip empty rows
                if (empty(array_filter($row, function($value) { return trim($value) !== ''; }))) {
                    continue;
                }
                
                try {
                    // Ensure row has enough columns
                    if (!is_array($row) || count($row) < 1) {
                        $errors[] = "Row {$rowNumber}: Invalid row data";
                        continue;
                    }
                    
                    // Get values from row
                    $name = isset($columnMap['name']) && isset($row[$columnMap['name']]) ? trim($row[$columnMap['name']] ?? '') : '';
                    
                    // If name column not found, try first column as fallback
                    if (empty($name) && count($row) > 0) {
                        $name = trim($row[0] ?? '');
                    }
                    
                    if (empty($name)) {
                        $errors[] = "Row {$rowNumber}: Name is required (no 'Name' column found or empty)";
                        continue;
                    }
                    
                    $sku = isset($columnMap['sku']) ? trim($row[$columnMap['sku']] ?? '') : '';
                    $type = isset($columnMap['type']) ? strtolower(trim($row[$columnMap['type']] ?? 'simple')) : 'simple';
                    $price = isset($columnMap['price']) ? (float) ($row[$columnMap['price']] ?? 0) : 0;
                    $salePrice = isset($columnMap['sale_price']) ? ($row[$columnMap['sale_price']] ? (float) $row[$columnMap['sale_price']] : null) : null;
                    $stockQuantity = isset($columnMap['stock_quantity']) ? (int) ($row[$columnMap['stock_quantity']] ?? 0) : 0;
                    $status = isset($columnMap['status']) ? strtolower(trim($row[$columnMap['status']] ?? 'draft')) : 'draft';
                    $shortDescription = isset($columnMap['short_description']) ? trim($row[$columnMap['short_description']] ?? '') : '';
                    $description = isset($columnMap['description']) ? trim($row[$columnMap['description']] ?? '') : '';
                    $categories = isset($columnMap['categories']) ? trim($row[$columnMap['categories']] ?? '') : '';
                    $tags = isset($columnMap['tags']) ? trim($row[$columnMap['tags']] ?? '') : '';
                    $featured = isset($columnMap['featured']) ? strtolower(trim($row[$columnMap['featured']] ?? '')) : '';
                    $allowReviews = isset($columnMap['allow_reviews']) ? strtolower(trim($row[$columnMap['allow_reviews']] ?? '')) : '';
                    $metaTitle = isset($columnMap['meta_title']) ? trim($row[$columnMap['meta_title']] ?? '') : '';
                    $metaDescription = isset($columnMap['meta_description']) ? trim($row[$columnMap['meta_description']] ?? '') : '';
                    $images = isset($columnMap['images']) ? trim($row[$columnMap['images']] ?? '') : '';
                    
                    // Validate type
                    if (!in_array($type, ['simple', 'variable', 'virtual'])) {
                        $type = 'simple';
                    }
                    
                    // Validate status
                    if (!in_array($status, ['draft', 'pending', 'active', 'inactive'])) {
                        $status = 'draft';
                    }
                    
                    // Auto-generate SKU if not provided
                    if (empty($sku)) {
                        $sku = $this->generateUniqueSku();
                    }
                    
                    // Check if product exists by SKU
                    $existingProduct = VendorProduct::where('vendor_id', $vendor->id)
                        ->where('sku', $sku)
                        ->first();
                    
                    // Generate slug
                    $baseSlug = \Str::slug($name);
                    $slug = $baseSlug;
                    $counter = 1;
                    while (VendorProduct::where('slug', $slug)->where('id', '!=', $existingProduct?->id)->exists()) {
                        $slug = $baseSlug . '-' . $counter;
                        $counter++;
                    }
                    
                    // Prepare product data
                    $productData = [
                        'vendor_id' => $vendor->id,
                        'name' => $name,
                        'slug' => $slug,
                        'type' => $type,
                        'price' => max(0, $price), // Ensure non-negative
                        'sale_price' => $salePrice && $salePrice > 0 ? $salePrice : null,
                        'stock_quantity' => $type === 'virtual' ? 0 : max(0, $stockQuantity),
                        'sku' => $sku,
                        'status' => $status,
                        'approval_status' => 'pending',
                        'short_description' => $shortDescription,
                        'description' => $description,
                        'featured' => in_array($featured, ['yes', 'y', '1', 'true']),
                        'allow_reviews' => !in_array($allowReviews, ['no', 'n', '0', 'false']),
                        'meta_title' => $metaTitle,
                        'meta_description' => $metaDescription,
                    ];
                    
                    // Validate required fields before saving
                    if (empty($productData['name'])) {
                        $errors[] = "Row {$rowNumber}: Product name cannot be empty";
                        continue;
                    }
                    
                    if ($existingProduct) {
                        // Update existing product
                        $existingProduct->update($productData);
                        $product = $existingProduct;
                        $updated++;
                        \Log::info("Product updated via import", ['product_id' => $product->id, 'sku' => $sku, 'name' => $name]);
                    } else {
                        // Create new product
                        $product = VendorProduct::create($productData);
                        $imported++;
                        \Log::info("Product created via import", ['product_id' => $product->id, 'sku' => $sku, 'name' => $name]);
                    }
                    
                    // Refresh product to ensure it's saved
                    $product->refresh();
                    
                    // Handle images
                    if (!empty($images)) {
                        $imageUrls = array_map('trim', explode(',', $images));
                        $imageUrls = array_filter($imageUrls);
                        if (!empty($imageUrls)) {
                            $product->update(['images' => array_values($imageUrls)]);
                        }
                    }
                    
                    // Handle categories
                    if (!empty($categories)) {
                        $product->categories()->delete();
                        $categoryNames = array_map('trim', explode(',', $categories));
                        foreach ($categoryNames as $categoryName) {
                            if (!empty($categoryName)) {
                                $category = \App\Models\ProductCategory::where('name', $categoryName)
                                    ->where('is_active', true)
                                    ->first();
                                
                                if ($category) {
                                    \App\Models\VendorProductCategory::firstOrCreate([
                                        'vendor_id' => $vendor->id,
                                        'product_id' => $product->id,
                                        'category_id' => $category->id,
                                    ]);
                                }
                            }
                        }
                    }
                    
                    // Handle tags
                    if (!empty($tags)) {
                        $product->tags()->delete();
                        $tagNames = array_map('trim', explode(',', $tags));
                        foreach ($tagNames as $tagName) {
                            if (!empty($tagName)) {
                                \App\Models\VendorProductTag::create([
                                    'vendor_id' => $vendor->id,
                                    'product_id' => $product->id,
                                    'name' => $tagName,
                                    'slug' => \Str::slug($tagName),
                                ]);
                            }
                        }
                    }
                    
                } catch (\Exception $e) {
                    $errorMsg = "Row {$rowNumber}: " . $e->getMessage();
                    $errors[] = $errorMsg;
                    \Log::error('Product import error', [
                        'row' => $rowNumber,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);
                }
            }
            
            \Log::info('Import completed', [
                'imported' => $imported,
                'updated' => $updated,
                'errors' => count($errors),
                'vendor_id' => $vendor->id
            ]);
            
            $message = "Import completed. {$imported} products imported, {$updated} products updated.";
            if (!empty($errors)) {
                $message .= " " . count($errors) . " error(s) occurred.";
                return back()
                    ->with('success', $message)
                    ->with('import_errors', $errors)
                    ->with('import_stats', [
                        'imported' => $imported,
                        'updated' => $updated,
                        'errors' => count($errors),
                    ]);
            }
            
            if ($imported === 0 && $updated === 0) {
                // No products were processed - likely an issue with CSV format
                return back()
                    ->withErrors(['file' => 'No products were imported. Please check that your CSV file has a "Name" column and contains data rows.'])
                    ->with('import_stats', [
                        'imported' => 0,
                        'updated' => 0,
                        'errors' => count($errors),
                    ]);
            }
            
            return back()
                ->with('success', $message)
                ->with('import_stats', [
                    'imported' => $imported,
                    'updated' => $updated,
                    'errors' => 0,
                ]);
            
        } catch (\Exception $e) {
            \Log::error('Import exception', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $request->file('file')?->getClientOriginalName()
            ]);
            return back()->withErrors(['file' => 'Error processing file: ' . $e->getMessage()]);
        }
    }
    
    private function parseCsv($file)
    {
        $data = [];
        $filePath = $file->getRealPath();
        
        if (!file_exists($filePath)) {
            \Log::error('CSV file not found', ['path' => $filePath]);
            return [];
        }
        
        $handle = fopen($filePath, 'r');
        
        if (!$handle) {
            \Log::error('Failed to open CSV file', ['path' => $filePath]);
            return [];
        }
        
        // Skip BOM if present
        $firstLine = fgets($handle);
        $hasBOM = false;
        if ($firstLine && substr($firstLine, 0, 3) === "\xEF\xBB\xBF") {
            $hasBOM = true;
            $firstLine = substr($firstLine, 3);
        }
        
        rewind($handle);
        if ($hasBOM) {
            fseek($handle, 3);
        }
        
        $lineNumber = 0;
        while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
            $lineNumber++;
            
            // Skip completely empty rows
            $filteredRow = array_filter($row, function($value) {
                return trim($value) !== '';
            });
            
            if (!empty($filteredRow)) {
                $data[] = $row;
            }
        }
        
        fclose($handle);
        
        \Log::info('CSV parsed', [
            'file' => $file->getClientOriginalName(),
            'rows' => count($data),
            'hasBOM' => $hasBOM
        ]);
        
        return $data;
    }
    
    public function downloadSample($type = 'csv')
    {
        if (!in_array($type, ['csv', 'xlsx'])) {
            return back()->withErrors(['type' => 'Invalid sample type.']);
        }
        
        if ($type === 'csv') {
            $filename = 'product_import_sample.csv';
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ];
            
            $callback = function() {
                $file = fopen('php://output', 'w');
                
                // Add UTF-8 BOM for Excel compatibility
                fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
                
                // Headers with examples
                fputcsv($file, [
                    'Name',
                    'SKU',
                    'Type',
                    'Price',
                    'Sale Price',
                    'Stock Quantity',
                    'Status',
                    'Short Description',
                    'Description',
                    'Categories (comma-separated)',
                    'Tags (comma-separated)',
                    'Featured (yes/no)',
                    'Allow Reviews (yes/no)',
                    'Meta Title',
                    'Meta Description',
                    'Images (comma-separated URLs)',
                ]);
                
                // Sample rows
                fputcsv($file, [
                    'Premium Wireless Headphones',
                    'PROD-HEAD001',
                    'simple',
                    '29999.00',
                    '24999.00',
                    '50',
                    'pending',
                    'High-quality wireless headphones with noise cancellation',
                    'Experience premium sound quality with our wireless headphones. Features include active noise cancellation, 30-hour battery life, and comfortable over-ear design.',
                    'Electronics, Audio',
                    'wireless, headphones, audio',
                    'yes',
                    'yes',
                    'Premium Wireless Headphones - Best Audio Quality',
                    'Buy premium wireless headphones with noise cancellation. 30-hour battery life. Free shipping.',
                    'https://example.com/image1.jpg, https://example.com/image2.jpg',
                ]);
                
                fputcsv($file, [
                    'Organic Cotton T-Shirt',
                    'PROD-TSHIRT001',
                    'simple',
                    '4999.00',
                    '',
                    '100',
                    'pending',
                    'Comfortable organic cotton t-shirt',
                    'Made from 100% organic cotton, this t-shirt is soft, breathable, and environmentally friendly.',
                    'Clothing, T-Shirts',
                    'organic, cotton, eco-friendly',
                    'no',
                    'yes',
                    'Organic Cotton T-Shirt - Eco Friendly',
                    'Sustainable organic cotton t-shirt. Comfortable and eco-friendly. Available in multiple colors.',
                    'https://example.com/tshirt1.jpg',
                ]);
                
                fputcsv($file, [
                    'Online Course: Web Development',
                    'VIRT-COURSE001',
                    'virtual',
                    '19999.00',
                    '14999.00',
                    '0',
                    'pending',
                    'Complete web development course',
                    'Learn full-stack web development with this comprehensive online course. Includes HTML, CSS, JavaScript, and more.',
                    'Education, Courses',
                    'course, online, education',
                    'yes',
                    'yes',
                    'Web Development Course - Learn Online',
                    'Complete web development course online. Learn HTML, CSS, JavaScript and more.',
                    '',
                ]);
                
                fclose($file);
            };
            
            return response()->stream($callback, 200, $headers);
        }
        
        // For Excel, we'd need a library like PhpSpreadsheet
        return back()->withErrors(['type' => 'Excel sample not yet implemented. Please use CSV.']);
    }

    private function getSkuSettings(): array
    {
        $settings = AdminSetting::getValue('admin_settings_sku', [
            'prefix' => 'TFD',
            'digits' => 13,
        ]);

        $prefix = strtoupper(trim($settings['prefix'] ?? 'TFD'));
        $digits = (int) ($settings['digits'] ?? 13);

        if ($digits < 6) {
            $digits = 6;
        }

        if ($digits > 20) {
            $digits = 20;
        }

        if ($prefix === '') {
            $prefix = 'TFD';
        }

        return [$prefix, $digits];
    }

    private function generateSkuDigits(int $length): string
    {
        $digits = '';
        for ($i = 0; $i < $length; $i++) {
            $digits .= (string) random_int(0, 9);
        }

        return $digits;
    }

    private function skuExists(string $sku, array $reserved = []): bool
    {
        if (in_array($sku, $reserved, true)) {
            return true;
        }

        return VendorProduct::where('sku', $sku)->exists()
            || VendorProductVariation::where('sku', $sku)->exists();
    }

    private function generateUniqueSku(array $reserved = []): string
    {
        [$prefix, $digits] = $this->getSkuSettings();

        do {
            $sku = $prefix . $this->generateSkuDigits($digits);
        } while ($this->skuExists($sku, $reserved));

        return $sku;
    }
}

