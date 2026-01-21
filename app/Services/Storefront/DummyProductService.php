<?php

namespace App\Services\Storefront;

use App\Models\Vendor;
use App\Models\VendorProduct;
use Illuminate\Support\Str;

class DummyProductService
{
    protected array $productData = [
        'electronics' => [
            ['name' => 'Samsung Galaxy S23 Ultra 5G', 'price' => 450000, 'sale_price' => 420000, 'rating' => 4.8, 'reviews' => 1245],
            ['name' => 'Apple iPhone 15 Pro Max', 'price' => 850000, 'sale_price' => 799000, 'rating' => 4.9, 'reviews' => 2100],
            ['name' => 'Sony WH-1000XM5 Wireless Headphones', 'price' => 180000, 'sale_price' => 165000, 'rating' => 4.7, 'reviews' => 856],
            ['name' => 'MacBook Pro 16-inch M3', 'price' => 2500000, 'sale_price' => 2350000, 'rating' => 4.9, 'reviews' => 432],
            ['name' => 'Samsung 55-inch 4K Smart TV', 'price' => 650000, 'sale_price' => 580000, 'rating' => 4.6, 'reviews' => 678],
            ['name' => 'PlayStation 5 Console', 'price' => 450000, 'sale_price' => 425000, 'rating' => 4.8, 'reviews' => 923],
            ['name' => 'Canon EOS R6 Mark II Camera', 'price' => 3200000, 'sale_price' => 2990000, 'rating' => 4.9, 'reviews' => 234],
            ['name' => 'Dell XPS 15 Laptop', 'price' => 1800000, 'sale_price' => 1690000, 'rating' => 4.7, 'reviews' => 567],
        ],
        'fashion' => [
            ['name' => 'Nike Air Max 270 Running Shoes', 'price' => 45000, 'sale_price' => 38000, 'rating' => 4.6, 'reviews' => 1234],
            ['name' => 'Adidas Originals Trefoil Hoodie', 'price' => 25000, 'sale_price' => 22000, 'rating' => 4.5, 'reviews' => 789],
            ['name' => 'Levi\'s 501 Original Jeans', 'price' => 35000, 'sale_price' => 29900, 'rating' => 4.7, 'reviews' => 1456],
            ['name' => 'Gucci GG Supreme Belt', 'price' => 280000, 'sale_price' => 250000, 'rating' => 4.8, 'reviews' => 234],
            ['name' => 'Ray-Ban Aviator Classic Sunglasses', 'price' => 45000, 'sale_price' => 39900, 'rating' => 4.6, 'reviews' => 567],
            ['name' => 'Calvin Klein Cotton T-Shirt Pack', 'price' => 18000, 'sale_price' => 15000, 'rating' => 4.4, 'reviews' => 890],
            ['name' => 'Puma Suede Classic Sneakers', 'price' => 32000, 'sale_price' => 28000, 'rating' => 4.5, 'reviews' => 678],
            ['name' => 'Tommy Hilfiger Polo Shirt', 'price' => 22000, 'sale_price' => 19000, 'rating' => 4.6, 'reviews' => 456],
        ],
        'household' => [
            ['name' => 'Dyson V15 Detect Cordless Vacuum', 'price' => 450000, 'sale_price' => 420000, 'rating' => 4.8, 'reviews' => 567],
            ['name' => 'Instant Pot Duo 7-in-1 Pressure Cooker', 'price' => 85000, 'sale_price' => 75000, 'rating' => 4.7, 'reviews' => 1234],
            ['name' => 'KitchenAid Stand Mixer', 'price' => 280000, 'sale_price' => 250000, 'rating' => 4.9, 'reviews' => 890],
            ['name' => 'Ninja Foodi 8-in-1 Air Fryer', 'price' => 120000, 'sale_price' => 105000, 'rating' => 4.6, 'reviews' => 678],
            ['name' => 'Philips Air Fryer XXL', 'price' => 95000, 'sale_price' => 85000, 'rating' => 4.5, 'reviews' => 456],
            ['name' => 'Shark Navigator Lift-Away Vacuum', 'price' => 180000, 'sale_price' => 165000, 'rating' => 4.7, 'reviews' => 789],
            ['name' => 'Cuisinart Coffee Maker', 'price' => 65000, 'sale_price' => 58000, 'rating' => 4.6, 'reviews' => 567],
            ['name' => 'OXO Good Grips Kitchen Tools Set', 'price' => 45000, 'sale_price' => 39900, 'rating' => 4.5, 'reviews' => 345],
        ],
        'beauty' => [
            ['name' => 'L\'Oreal Paris Revitalift Anti-Aging Cream', 'price' => 12000, 'sale_price' => 9900, 'rating' => 4.4, 'reviews' => 1234],
            ['name' => 'Maybelline New York Mascara', 'price' => 3500, 'sale_price' => 2900, 'rating' => 4.5, 'reviews' => 2345],
            ['name' => 'Olay Regenerist Micro-Sculpting Cream', 'price' => 15000, 'sale_price' => 12900, 'rating' => 4.6, 'reviews' => 890],
            ['name' => 'Neutrogena Ultra Gentle Cleanser', 'price' => 5500, 'sale_price' => 4500, 'rating' => 4.5, 'reviews' => 1456],
            ['name' => 'CeraVe Hydrating Facial Cleanser', 'price' => 6500, 'sale_price' => 5500, 'rating' => 4.7, 'reviews' => 234],
            ['name' => 'The Ordinary Niacinamide Serum', 'price' => 8500, 'sale_price' => 7500, 'rating' => 4.6, 'reviews' => 567],
            ['name' => 'MAC Studio Fix Foundation', 'price' => 18000, 'sale_price' => 16500, 'rating' => 4.8, 'reviews' => 678],
            ['name' => 'Nivea Soft Moisturizing Cream', 'price' => 2500, 'sale_price' => 2000, 'rating' => 4.4, 'reviews' => 1234],
        ],
        'sports' => [
            ['name' => 'Nike Dri-FIT Training Shorts', 'price' => 12000, 'sale_price' => 9900, 'rating' => 4.5, 'reviews' => 456],
            ['name' => 'Adidas Performance Running Shorts', 'price' => 10000, 'sale_price' => 8500, 'rating' => 4.4, 'reviews' => 345],
            ['name' => 'Under Armour HeatGear Compression Shirt', 'price' => 15000, 'sale_price' => 12900, 'rating' => 4.6, 'reviews' => 567],
            ['name' => 'Yoga Mat Premium Non-Slip', 'price' => 8500, 'sale_price' => 7500, 'rating' => 4.5, 'reviews' => 789],
            ['name' => 'Resistance Bands Set 5-Piece', 'price' => 12000, 'sale_price' => 10500, 'rating' => 4.4, 'reviews' => 234],
            ['name' => 'Adjustable Dumbbells 40kg Set', 'price' => 85000, 'sale_price' => 75000, 'rating' => 4.7, 'reviews' => 123],
            ['name' => 'Fitbit Charge 6 Fitness Tracker', 'price' => 95000, 'sale_price' => 85000, 'rating' => 4.6, 'reviews' => 456],
            ['name' => 'Garmin Forerunner 265 GPS Watch', 'price' => 180000, 'sale_price' => 165000, 'rating' => 4.8, 'reviews' => 234],
        ],
    ];

    protected array $descriptions = [
        'electronics' => 'Premium quality electronics with cutting-edge technology and exceptional performance. Perfect for modern lifestyle needs.',
        'fashion' => 'Stylish and trendy fashion items that combine comfort with elegance. Made from high-quality materials for lasting durability.',
        'household' => 'Essential household items designed to make your daily life easier and more efficient. Quality guaranteed for long-lasting use.',
        'beauty' => 'Professional-grade beauty and skincare products for radiant, healthy-looking skin. Formulated with premium ingredients.',
        'sports' => 'High-performance sports and fitness equipment designed for athletes and fitness enthusiasts. Built to last and enhance performance.',
    ];

    /**
     * Generate dummy products for a vendor
     */
    public function generateDummyProducts(Vendor $vendor, int $count = 20): array
    {
        $categories = array_keys($this->productData);
        $allProducts = [];
        
        foreach ($categories as $category) {
            $allProducts = array_merge($allProducts, $this->productData[$category]);
        }
        
        shuffle($allProducts);
        $selectedProducts = array_slice($allProducts, 0, min($count, count($allProducts)));
        
        $dummyProducts = [];
        foreach ($selectedProducts as $index => $product) {
            $category = $this->getCategoryForProduct($product['name']);
            $dummyProducts[] = [
                'id' => 'dummy_' . ($index + 1),
                'name' => $product['name'],
                'slug' => Str::slug($product['name']),
                'description' => $this->descriptions[$category] ?? 'High-quality product designed for your needs.',
                'short_description' => 'Premium quality product with excellent features.',
                'price' => $product['price'],
                'sale_price' => $product['sale_price'] ?? null,
                'sku' => 'SKU-' . strtoupper(Str::random(8)),
                'images' => [
                    'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=800&h=800&fit=crop',
                    'https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=800&h=800&fit=crop',
                    'https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=800&h=800&fit=crop',
                ],
                'category' => $category,
                'average_rating' => $product['rating'],
                'total_reviews' => $product['reviews'],
                'stock_quantity' => rand(10, 100),
                'featured' => $index < 3,
                'is_promoted' => $index < 2,
                'created_at' => now()->subDays(rand(1, 90))->toISOString(),
            ];
        }
        
        return $dummyProducts;
    }

    /**
     * Get category for a product name
     */
    protected function getCategoryForProduct(string $productName): string
    {
        $name = strtolower($productName);
        
        if (str_contains($name, 'phone') || str_contains($name, 'laptop') || str_contains($name, 'tv') || 
            str_contains($name, 'camera') || str_contains($name, 'headphone') || str_contains($name, 'playstation')) {
            return 'electronics';
        }
        
        if (str_contains($name, 'nike') || str_contains($name, 'adidas') || str_contains($name, 'jeans') || 
            str_contains($name, 'shirt') || str_contains($name, 'shoes') || str_contains($name, 'sunglasses') || 
            str_contains($name, 'belt') || str_contains($name, 'gucci') || str_contains($name, 'calvin') || 
            str_contains($name, 'tommy') || str_contains($name, 'puma')) {
            return 'fashion';
        }
        
        if (str_contains($name, 'vacuum') || str_contains($name, 'cooker') || str_contains($name, 'mixer') || 
            str_contains($name, 'fryer') || str_contains($name, 'coffee') || str_contains($name, 'kitchen')) {
            return 'household';
        }
        
        if (str_contains($name, 'cream') || str_contains($name, 'mascara') || str_contains($name, 'cleanser') || 
            str_contains($name, 'serum') || str_contains($name, 'foundation') || str_contains($name, 'l\'oreal') || 
            str_contains($name, 'maybelline') || str_contains($name, 'olay') || str_contains($name, 'neutrogena')) {
            return 'beauty';
        }
        
        if (str_contains($name, 'training') || str_contains($name, 'running') || str_contains($name, 'yoga') || 
            str_contains($name, 'dumbbell') || str_contains($name, 'fitness') || str_contains($name, 'garmin') || 
            str_contains($name, 'fitbit')) {
            return 'sports';
        }
        
        return 'electronics';
    }

    /**
     * Get featured products
     */
    public function getFeaturedProducts(array $products): array
    {
        return array_filter($products, fn($p) => $p['featured'] ?? false);
    }

    /**
     * Get bestseller products (by reviews)
     */
    public function getBestsellers(array $products): array
    {
        $sorted = $products;
        usort($sorted, fn($a, $b) => ($b['total_reviews'] ?? 0) <=> ($a['total_reviews'] ?? 0));
        return array_slice($sorted, 0, 8);
    }

    /**
     * Get new arrivals
     */
    public function getNewArrivals(array $products): array
    {
        $sorted = $products;
        usort($sorted, fn($a, $b) => strtotime($b['created_at'] ?? 'now') <=> strtotime($a['created_at'] ?? 'now'));
        return array_slice($sorted, 0, 8);
    }

    /**
     * Get products by category
     */
    public function getProductsByCategory(array $products): array
    {
        $categorized = [];
        foreach ($products as $product) {
            $category = $product['category'] ?? 'general';
            if (!isset($categorized[$category])) {
                $categorized[$category] = [];
            }
            $categorized[$category][] = $product;
        }
        return $categorized;
    }
}

