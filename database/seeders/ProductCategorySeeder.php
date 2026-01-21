<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ProductCategory;

class ProductCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Electronics',
                'slug' => 'electronics',
                'description' => 'Latest gadgets, smartphones, laptops, and electronic devices',
                'icon' => 'phone',
                'is_active' => true,
                'subcategories' => [
                    ['name' => 'Smartphones', 'slug' => 'smartphones', 'icon' => 'phone'],
                    ['name' => 'Laptops', 'slug' => 'laptops', 'icon' => 'laptop'],
                    ['name' => 'Tablets', 'slug' => 'tablets', 'icon' => 'tablet'],
                    ['name' => 'Headphones', 'slug' => 'headphones', 'icon' => 'headphones'],
                    ['name' => 'Cameras', 'slug' => 'cameras', 'icon' => 'camera'],
                ]
            ],
            [
                'name' => 'Fashion & Clothing',
                'slug' => 'fashion-clothing',
                'description' => 'Trendy clothing, shoes, and accessories for men, women, and kids',
                'icon' => 'bag',
                'is_active' => true,
                'subcategories' => [
                    ['name' => "Men's Clothing", 'slug' => 'mens-clothing', 'icon' => 'person'],
                    ['name' => "Women's Clothing", 'slug' => 'womens-clothing', 'icon' => 'person-dress'],
                    ['name' => "Kids' Clothing", 'slug' => 'kids-clothing', 'icon' => 'person-heart'],
                    ['name' => 'Shoes', 'slug' => 'shoes', 'icon' => 'shoe-prints'],
                    ['name' => 'Bags & Luggage', 'slug' => 'bags-luggage', 'icon' => 'bag'],
                ]
            ],
            [
                'name' => 'Home & Living',
                'slug' => 'home-living',
                'description' => 'Furniture, home decor, kitchenware, and household essentials',
                'icon' => 'house',
                'is_active' => true,
                'subcategories' => [
                    ['name' => 'Furniture', 'slug' => 'furniture', 'icon' => 'sofa'],
                    ['name' => 'Kitchen & Dining', 'slug' => 'kitchen-dining', 'icon' => 'cup-hot'],
                    ['name' => 'Bedding', 'slug' => 'bedding', 'icon' => 'bed'],
                    ['name' => 'Home Decor', 'slug' => 'home-decor', 'icon' => 'lightbulb'],
                    ['name' => 'Storage', 'slug' => 'storage', 'icon' => 'box'],
                ]
            ],
            [
                'name' => 'Beauty & Personal Care',
                'slug' => 'beauty-personal-care',
                'description' => 'Skincare, makeup, fragrances, and personal care products',
                'icon' => 'heart',
                'is_active' => true,
                'subcategories' => [
                    ['name' => 'Skincare', 'slug' => 'skincare', 'icon' => 'droplet'],
                    ['name' => 'Makeup', 'slug' => 'makeup', 'icon' => 'palette'],
                    ['name' => 'Fragrances', 'slug' => 'fragrances', 'icon' => 'flower2'],
                    ['name' => 'Hair Care', 'slug' => 'hair-care', 'icon' => 'scissors'],
                    ['name' => 'Men\'s Grooming', 'slug' => 'mens-grooming', 'icon' => 'razor'],
                ]
            ],
            [
                'name' => 'Sports & Outdoors',
                'slug' => 'sports-outdoors',
                'description' => 'Sports equipment, fitness gear, and outdoor adventure supplies',
                'icon' => 'trophy',
                'is_active' => true,
                'subcategories' => [
                    ['name' => 'Fitness Equipment', 'slug' => 'fitness-equipment', 'icon' => 'dumbbell'],
                    ['name' => 'Sports Apparel', 'slug' => 'sports-apparel', 'icon' => 'tshirt'],
                    ['name' => 'Outdoor Gear', 'slug' => 'outdoor-gear', 'icon' => 'backpack'],
                    ['name' => 'Camping', 'slug' => 'camping', 'icon' => 'tent'],
                    ['name' => 'Water Sports', 'slug' => 'water-sports', 'icon' => 'water'],
                ]
            ],
            [
                'name' => 'Books & Media',
                'slug' => 'books-media',
                'description' => 'Books, e-books, movies, music, and educational materials',
                'icon' => 'book',
                'is_active' => true,
                'subcategories' => [
                    ['name' => 'Fiction', 'slug' => 'fiction', 'icon' => 'book'],
                    ['name' => 'Non-Fiction', 'slug' => 'non-fiction', 'icon' => 'journal'],
                    ['name' => 'Educational', 'slug' => 'educational', 'icon' => 'mortarboard'],
                    ['name' => 'Children\'s Books', 'slug' => 'childrens-books', 'icon' => 'bookmark-heart'],
                    ['name' => 'E-Books', 'slug' => 'e-books', 'icon' => 'tablet'],
                ]
            ],
            [
                'name' => 'Toys & Games',
                'slug' => 'toys-games',
                'description' => 'Toys, games, puzzles, and entertainment for all ages',
                'icon' => 'controller',
                'is_active' => true,
                'subcategories' => [
                    ['name' => 'Action Figures', 'slug' => 'action-figures', 'icon' => 'person-arms-up'],
                    ['name' => 'Board Games', 'slug' => 'board-games', 'icon' => 'grid-3x3'],
                    ['name' => 'Puzzles', 'slug' => 'puzzles', 'icon' => 'puzzle'],
                    ['name' => 'Educational Toys', 'slug' => 'educational-toys', 'icon' => 'lightbulb'],
                    ['name' => 'Video Games', 'slug' => 'video-games', 'icon' => 'joystick'],
                ]
            ],
            [
                'name' => 'Automotive',
                'slug' => 'automotive',
                'description' => 'Car accessories, parts, tools, and automotive supplies',
                'icon' => 'car-front',
                'is_active' => true,
                'subcategories' => [
                    ['name' => 'Car Accessories', 'slug' => 'car-accessories', 'icon' => 'car-front'],
                    ['name' => 'Car Parts', 'slug' => 'car-parts', 'icon' => 'gear'],
                    ['name' => 'Tools & Equipment', 'slug' => 'tools-equipment', 'icon' => 'wrench'],
                    ['name' => 'Car Care', 'slug' => 'car-care', 'icon' => 'droplet'],
                    ['name' => 'Motorcycle', 'slug' => 'motorcycle', 'icon' => 'bicycle'],
                ]
            ],
            [
                'name' => 'Health & Wellness',
                'slug' => 'health-wellness',
                'description' => 'Health supplements, vitamins, fitness trackers, and wellness products',
                'icon' => 'heart-pulse',
                'is_active' => true,
                'subcategories' => [
                    ['name' => 'Vitamins & Supplements', 'slug' => 'vitamins-supplements', 'icon' => 'capsule'],
                    ['name' => 'Fitness Trackers', 'slug' => 'fitness-trackers', 'icon' => 'watch'],
                    ['name' => 'Medical Devices', 'slug' => 'medical-devices', 'icon' => 'bandaid'],
                    ['name' => 'Wellness Products', 'slug' => 'wellness-products', 'icon' => 'flower1'],
                    ['name' => 'First Aid', 'slug' => 'first-aid', 'icon' => 'cross'],
                ]
            ],
            [
                'name' => 'Pet Supplies',
                'slug' => 'pet-supplies',
                'description' => 'Food, toys, accessories, and care products for your pets',
                'icon' => 'heart',
                'is_active' => true,
                'subcategories' => [
                    ['name' => 'Dog Supplies', 'slug' => 'dog-supplies', 'icon' => 'heart'],
                    ['name' => 'Cat Supplies', 'slug' => 'cat-supplies', 'icon' => 'heart'],
                    ['name' => 'Pet Food', 'slug' => 'pet-food', 'icon' => 'cup-straw'],
                    ['name' => 'Pet Toys', 'slug' => 'pet-toys', 'icon' => 'balloon'],
                    ['name' => 'Pet Accessories', 'slug' => 'pet-accessories', 'icon' => 'tag'],
                ]
            ],
        ];

        foreach ($categories as $categoryData) {
            $subcategories = $categoryData['subcategories'] ?? [];
            unset($categoryData['subcategories']);

            $category = ProductCategory::create($categoryData);

            // Create subcategories
            foreach ($subcategories as $subData) {
                ProductCategory::create([
                    'name' => $subData['name'],
                    'slug' => $subData['slug'],
                    'icon' => $subData['icon'],
                    'parent_id' => $category->id,
                    'is_active' => true,
                ]);
            }
        }
    }
}
