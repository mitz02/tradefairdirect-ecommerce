<?php

namespace App\Services\Vendor;

use App\Models\Vendor;
use App\Models\VendorProduct;
use App\Models\ProductImage;
use App\Models\VendorCategory;
use App\Services\ImageService;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class VendorProductService
{
    protected ImageService $imageService;

    public function __construct(ImageService $imageService)
    {
        $this->imageService = $imageService;
    }

    /**
     * Create a new product
     */
    public function createProduct(Vendor $vendor, array $data): VendorProduct
    {
        return DB::transaction(function () use ($vendor, $data) {
            // Generate slug
            $slug = $this->generateSlug($data['name']);

            // Create product
            $product = $vendor->products()->create([
                'name' => $data['name'],
                'slug' => $slug,
                'description' => $data['description'],
                'short_description' => $data['short_description'] ?? null,
                'price' => $data['price'],
                'compare_price' => $data['compare_price'] ?? null,
                'cost_price' => $data['cost_price'] ?? null,
                'sku' => $data['sku'] ?? null,
                'barcode' => $data['barcode'] ?? null,
                'quantity' => $data['quantity'] ?? 0,
                'low_stock_threshold' => $data['low_stock_threshold'] ?? 10,
                'weight' => $data['weight'] ?? null,
                'length' => $data['length'] ?? null,
                'width' => $data['width'] ?? null,
                'height' => $data['height'] ?? null,
                'weight_unit' => $data['weight_unit'] ?? 'kg',
                'dimension_unit' => $data['dimension_unit'] ?? 'cm',
                'is_virtual' => $data['is_virtual'] ?? false,
                'is_downloadable' => $data['is_downloadable'] ?? false,
                'manage_stock' => $data['manage_stock'] ?? true,
                'backorders' => $data['backorders'] ?? 'no',
                'is_featured' => $data['is_featured'] ?? false,
                'enable_reviews' => $data['enable_reviews'] ?? true,
                'tax_status' => $data['tax_status'] ?? 'taxable',
                'type' => $data['type'] ?? 'simple',
                'status' => 'draft',
            ]);

            // Handle images
            if (!empty($data['images'])) {
                $this->handleProductImages($product, $data['images']);
            }

            // Handle categories
            if (!empty($data['categories'])) {
                $product->categories()->attach($data['categories']);
            }

            return $product;
        });
    }

    /**
     * Update an existing product
     */
    public function updateProduct(VendorProduct $product, array $data): VendorProduct
    {
        return DB::transaction(function () use ($product, $data) {
            $product->update([
                'name' => $data['name'] ?? $product->name,
                'description' => $data['description'] ?? $product->description,
                'short_description' => $data['short_description'] ?? $product->short_description,
                'price' => $data['price'] ?? $product->price,
                'compare_price' => $data['compare_price'] ?? $product->compare_price,
                'cost_price' => $data['cost_price'] ?? $product->cost_price,
                'quantity' => $data['quantity'] ?? $product->quantity,
                'low_stock_threshold' => $data['low_stock_threshold'] ?? $product->low_stock_threshold,
                'is_featured' => $data['is_featured'] ?? $product->is_featured,
                'manage_stock' => $data['manage_stock'] ?? $product->manage_stock,
                'backorders' => $data['backorders'] ?? $product->backorders,
            ]);

            // Handle images
            if (!empty($data['images'])) {
                $this->handleProductImages($product, $data['images']);
            }

            // Handle categories
            if (isset($data['categories'])) {
                $product->categories()->sync($data['categories']);
            }

            return $product;
        });
    }

    /**
     * Handle product image uploads
     */
    public function handleProductImages(VendorProduct $product, array $imageFiles): void
    {
        $order = $product->images()->max('order') ?? 0;

        foreach ($imageFiles as $imageFile) {
            try {
                $uploadedImage = $this->imageService->upload($imageFile);

                ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $uploadedImage['paths']['original'],
                    'is_primary' => $order === 0,
                    'order' => ++$order,
                ]);
            } catch (\Exception $e) {
                \Log::error('Image upload failed: ' . $e->getMessage());
            }
        }
    }

    /**
     * Delete product with images
     */
    public function deleteProduct(VendorProduct $product): void
    {
        DB::transaction(function () use ($product) {
            // Delete images
            foreach ($product->images as $image) {
                $this->imageService->delete($image->image_path);
                $image->delete();
            }

            // Delete product
            $product->delete();
        });
    }

    /**
     * Publish a product
     */
    public function publishProduct(VendorProduct $product): void
    {
        $product->update([
            'status' => 'published',
            'is_published' => true,
            'published_at' => now(),
        ]);
    }

    /**
     * Duplicate a product
     */
    public function duplicateProduct(VendorProduct $product): VendorProduct
    {
        return DB::transaction(function () use ($product) {
            $newProduct = $product->replicate();
            $newProduct->slug = $this->generateSlug($product->name . ' Copy');
            $newProduct->status = 'draft';
            $newProduct->is_published = false;
            $newProduct->save();

            // Duplicate images
            foreach ($product->images as $image) {
                $newProduct->images()->create([
                    'image_path' => $image->image_path,
                    'alt_text' => $image->alt_text,
                    'caption' => $image->caption,
                    'is_primary' => $image->is_primary,
                    'order' => $image->order,
                ]);
            }

            // Duplicate categories
            $newProduct->categories()->attach($product->categories->pluck('id'));

            return $newProduct;
        });
    }

    /**
     * Generate unique product slug
     */
    protected function generateSlug(string $name): string
    {
        $slug = Str::slug($name);
        $originalSlug = $slug;
        $counter = 1;

        while (VendorProduct::where('slug', $slug)->exists()) {
            $slug = "{$originalSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
