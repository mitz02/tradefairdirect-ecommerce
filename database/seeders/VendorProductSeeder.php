<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\VendorProduct;
use App\Models\Vendor;
use App\Models\ProductCategory;

class VendorProductSeeder extends Seeder
{
    /**
     * Run the database seeder.
     */
    public function run(): void
    {
        $vendors = Vendor::all();
        
        if ($vendors->isEmpty()) {
            $this->command->warn('No vendors found. Run VendorSeeder first.');
            return;
        }

        $categories = ProductCategory::whereNull('parent_id')->get();
        
        if ($categories->isEmpty()) {
            $this->command->warn('No categories found. Run ProductCategorySeeder first.');
            return;
        }

        // Products for Tech Haven Store (vendor 1)
        $techVendor = $vendors->first();
        $electronicsCategory = $categories->where('slug', 'electronics')->first();
        
        if ($techVendor && $electronicsCategory) {
            $products = [
                [
                    'name' => 'iPhone 15 Pro Max',
                    'slug' => 'iphone-15-pro-max',
                    'description' => 'Latest flagship smartphone with A17 Pro chip, titanium design, and advanced camera system',
                    'price' => 1200000,
                    'sale_price' => 1100000,
                    'stock_quantity' => 50,
                    'images' => json_encode(['https://images.unsplash.com/photo-1632661674596-df8be070a5c5?w=800']),
                ],
                [
                    'name' => 'MacBook Pro 16" M3',
                    'slug' => 'macbook-pro-16-m3',
                    'description' => 'Powerful laptop with M3 chip, 16GB RAM, 512GB SSD for professionals',
                    'price' => 2500000,
                    'stock_quantity' => 30,
                    'images' => json_encode(['https://images.unsplash.com/photo-1517336714731-489689fd1ca8?w=800']),
                ],
                [
                    'name' => 'Samsung Galaxy S24 Ultra',
                    'slug' => 'samsung-s24-ultra',
                    'description' => 'Premium Android smartphone with S Pen, 200MP camera, and AI features',
                    'price' => 1000000,
                    'sale_price' => 950000,
                    'stock_quantity' => 45,
                    'images' => json_encode(['https://images.unsplash.com/photo-1610945415295-d9bbf067e59c?w=800']),
                ],
                [
                    'name' => 'Sony WH-1000XM5 Headphones',
                    'slug' => 'sony-wh1000xm5',
                    'description' => 'Industry-leading noise canceling wireless headphones',
                    'price' => 350000,
                    'stock_quantity' => 100,
                    'images' => json_encode(['https://images.unsplash.com/photo-1546435770-a3e426bf472b?w=800']),
                ],
                [
                    'name' => 'Dell XPS 13 Laptop',
                    'slug' => 'dell-xps-13',
                    'description' => 'Compact and powerful ultrabook with InfinityEdge display',
                    'price' => 1500000,
                    'sale_price' => 1400000,
                    'stock_quantity' => 25,
                    'images' => json_encode(['https://images.unsplash.com/photo-1593642632823-8f785ba67e45?w=800']),
                ],
            ];

            foreach ($products as $productData) {
                $product = VendorProduct::create(array_merge($productData, [
                    'vendor_id' => $techVendor->user_id,
                    'type' => 'simple',
                    'status' => 'published',
                    'approval_status' => 'approved',
                    'sku' => 'TECH-' . strtoupper(substr(md5($productData['name']), 0, 8)),
                ]));

                // Attach category via pivot table
                \DB::table('vendor_product_categories')->insert([
                    'vendor_id' => $techVendor->user_id,
                    'product_id' => $product->id,
                    'category_id' => $electronicsCategory->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $this->command->info('✓ Created 5 electronics products for Tech Haven Store');
        }

        // Products for Fresh Organic Market (vendor 2)
        if ($vendors->count() >= 2) {
            $ecoVendor = $vendors->skip(1)->first();
            
            $products = [
                [
                    'name' => 'Organic Fresh Strawberries',
                    'slug' => 'organic-strawberries',
                    'description' => 'Farm-fresh organic strawberries, pesticide-free (500g)',
                    'price' => 5000,
                    'stock_quantity' => 200,
                    'images' => json_encode(['https://images.unsplash.com/photo-1464965911861-746a04b4bca6?w=800']),
                ],
                [
                    'name' => 'Organic Avocados',
                    'slug' => 'organic-avocados',
                    'description' => 'Premium Hass avocados, perfect for smoothies and salads',
                    'price' => 8000,
                    'sale_price' => 7000,
                    'stock_quantity' => 150,
                    'images' => json_encode(['https://images.unsplash.com/photo-1523049673857-eb18f1d7b578?w=800']),
                ],
                [
                    'name' => 'Fresh Green Apples',
                    'slug' => 'green-apples',
                    'description' => 'Crisp and sweet green apples (1kg)',
                    'price' => 6000,
                    'stock_quantity' => 300,
                    'images' => json_encode(['https://images.unsplash.com/photo-1560806887-1e4cd0b6cbd6?w=800']),
                ],
                [
                    'name' => 'Organic Fresh Tomatoes',
                    'slug' => 'organic-tomatoes',
                    'description' => 'Vine-ripened organic tomatoes (1kg)',
                    'price' => 4000,
                    'stock_quantity' => 250,
                    'images' => json_encode(['https://images.unsplash.com/photo-1546470427425-1f1892ec0a2e?w=800']),
                ],
                [
                    'name' => 'Fresh Bananas',
                    'slug' => 'fresh-bananas',
                    'description' => 'Sweet and nutritious bananas (1 dozen)',
                    'price' => 3000,
                    'stock_quantity' => 400,
                    'images' => json_encode(['https://images.unsplash.com/photo-1603833665858-e61d17a86224?w=800']),
                ],
                [
                    'name' => 'Organic Bell Peppers',
                    'slug' => 'bell-peppers',
                    'description' => 'Colorful organic bell peppers mix (500g)',
                    'price' => 7000,
                    'sale_price' => 6000,
                    'stock_quantity' => 180,
                    'images' => json_encode(['https://images.unsplash.com/photo-1563565375-f3fdfdbefa83?w=800']),
                ],
            ];

            foreach ($products as $productData) {
                $product = VendorProduct::create(array_merge($productData, [
                    'vendor_id' => $ecoVendor->user_id,
                    'type' => 'simple',
                    'status' => 'published',
                    'approval_status' => 'approved',
                    'sku' => 'ECO-' . strtoupper(substr(md5($productData['name']), 0, 8)),
                ]));

                // Attach category via pivot table
                \DB::table('vendor_product_categories')->insert([
                    'vendor_id' => $ecoVendor->user_id,
                    'product_id' => $product->id,
                    'category_id' => $electronicsCategory->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $this->command->info('✓ Created 6 organic products for Fresh Organic Market');
        }

        // Products for Fashion Hub (vendor 3)
        if ($vendors->count() >= 3) {
            $fashionVendor = $vendors->skip(2)->first();
            $fashionCategory = $categories->where('slug', 'fashion-clothing')->first() ?? $electronicsCategory;
            
            $products = [
                [
                    'name' => 'Classic Denim Jacket',
                    'slug' => 'classic-denim-jacket',
                    'description' => 'Timeless denim jacket, perfect for any casual outfit',
                    'price' => 45000,
                    'sale_price' => 38000,
                    'stock_quantity' => 80,
                    'images' => json_encode(['https://images.unsplash.com/photo-1551028719-00167b16eac5?w=800']),
                ],
                [
                    'name' => 'Premium Leather Shoes',
                    'slug' => 'premium-leather-shoes',
                    'description' => 'Handcrafted genuine leather formal shoes',
                    'price' => 65000,
                    'stock_quantity' => 50,
                    'images' => json_encode(['https://images.unsplash.com/photo-1614252369475-531eba835eb1?w=800']),
                ],
                [
                    'name' => 'Designer Sunglasses',
                    'slug' => 'designer-sunglasses',
                    'description' => 'UV protection polarized sunglasses with premium frame',
                    'price' => 25000,
                    'sale_price' => 20000,
                    'stock_quantity' => 120,
                    'images' => json_encode(['https://images.unsplash.com/photo-1572635196237-14b3f281503f?w=800']),
                ],
                [
                    'name' => 'Cotton T-Shirt Pack',
                    'slug' => 'cotton-tshirt-pack',
                    'description' => 'Set of 3 premium cotton t-shirts in assorted colors',
                    'price' => 15000,
                    'stock_quantity' => 200,
                    'images' => json_encode(['https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=800']),
                ],
            ];

            foreach ($products as $productData) {
                $product = VendorProduct::create(array_merge($productData, [
                    'vendor_id' => $fashionVendor->user_id,
                    'type' => 'simple',
                    'status' => 'published',
                    'approval_status' => 'approved',
                    'sku' => 'FASH-' . strtoupper(substr(md5($productData['name']), 0, 8)),
                ]));

                // Attach category via pivot table
                \DB::table('vendor_product_categories')->insert([
                    'vendor_id' => $fashionVendor->user_id,
                    'product_id' => $product->id,
                    'category_id' => $fashionCategory->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $this->command->info('✓ Created 4 fashion products for Trendy Fashion Hub');
        }

        $totalProducts = VendorProduct::count();
        $this->command->info('');
        $this->command->info("Total products created: {$totalProducts}");
    }
}

