<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ProductCategory;
use App\Models\Admin;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get first admin or create a system admin
        $admin = Admin::first();
        if (!$admin) {
            $admin = Admin::create([
                'name' => 'System',
                'email' => 'system@admin.com',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
            ]);
        }

        $categories = [
            [
                'name' => 'Cosmetics, Creams & Skincare',
                'slug' => 'cosmetics-creams-skincare',
                'description' => 'Cosmetics, creams, and skincare products',
                'icon' => 'droplet',
                'is_active' => true,
                'subcategories' => [
                    ['name' => 'Body Creams & Lotions', 'slug' => 'body-creams-lotions', 'description' => 'Body creams and lotions'],
                    ['name' => 'Face Creams', 'slug' => 'face-creams', 'description' => 'Face creams'],
                    ['name' => 'Whitening & Toning Products', 'slug' => 'whitening-toning-products', 'description' => 'Whitening and toning products'],
                    ['name' => 'Anti-aging Products', 'slug' => 'anti-aging-products', 'description' => 'Anti-aging products'],
                    ['name' => 'Organic & Herbal Skincare', 'slug' => 'organic-herbal-skincare', 'description' => 'Organic and herbal skincare'],
                    ['name' => 'Body Oils & Serums', 'slug' => 'body-oils-serums', 'description' => 'Body oils and serums'],
                    ['name' => 'Sunscreen & Skin Protection', 'slug' => 'sunscreen-skin-protection', 'description' => 'Sunscreen and skin protection'],
                    ['name' => 'Dermatological & Treatment Products', 'slug' => 'dermatological-treatment-products', 'description' => 'Dermatological and treatment products'],
                ]
            ],
            [
                'name' => 'Soaps, Detergents & Bath Products',
                'slug' => 'soaps-detergents-bath-products',
                'description' => 'Soaps, detergents, and bath products',
                'icon' => 'bucket-fill',
                'is_active' => true,
                'subcategories' => [
                    ['name' => 'Bar Soaps', 'slug' => 'bar-soaps', 'description' => 'Bar soaps'],
                    ['name' => 'Liquid Soaps', 'slug' => 'liquid-soaps', 'description' => 'Liquid soaps'],
                    ['name' => 'Black Soap', 'slug' => 'black-soap', 'description' => 'Black soap'],
                    ['name' => 'Herbal & Medicated Soaps', 'slug' => 'herbal-medicated-soaps', 'description' => 'Herbal and medicated soaps'],
                    ['name' => 'Bath Gels & Shower Creams', 'slug' => 'bath-gels-shower-creams', 'description' => 'Bath gels and shower creams'],
                    ['name' => 'Detergents & Laundry Products', 'slug' => 'detergents-laundry-products', 'description' => 'Detergents and laundry products'],
                ]
            ],
            [
                'name' => 'Hair Products & Hair Accessories',
                'slug' => 'hair-products-hair-accessories',
                'description' => 'Hair products and hair accessories',
                'icon' => 'scissors',
                'is_active' => true,
                'subcategories' => [
                    ['name' => 'Hair Creams & Oils', 'slug' => 'hair-creams-oils', 'description' => 'Hair creams and oils'],
                    ['name' => 'Shampoos & Conditioners', 'slug' => 'shampoos-conditioners', 'description' => 'Shampoos and conditioners'],
                    ['name' => 'Hair Relaxers & Treatments', 'slug' => 'hair-relaxers-treatments', 'description' => 'Hair relaxers and treatments'],
                    ['name' => 'Hair Growth Products', 'slug' => 'hair-growth-products', 'description' => 'Hair growth products'],
                    ['name' => 'Wigs & Hair Extensions', 'slug' => 'wigs-hair-extensions', 'description' => 'Wigs and hair extensions'],
                    ['name' => 'Hair Tools (Clippers, Dryers)', 'slug' => 'hair-tools', 'description' => 'Hair tools including clippers and dryers'],
                    ['name' => 'Hair Accessories', 'slug' => 'hair-accessories', 'description' => 'Hair accessories'],
                ]
            ],
            [
                'name' => 'Makeup, Fragrance & Beauty Tools',
                'slug' => 'makeup-fragrance-beauty-tools',
                'description' => 'Makeup, fragrance, and beauty tools',
                'icon' => 'brush',
                'is_active' => true,
                'subcategories' => [
                    ['name' => 'Face Makeup (Foundation, Powder, Concealer)', 'slug' => 'face-makeup', 'description' => 'Face makeup including foundation, powder, and concealer'],
                    ['name' => 'Eye Makeup (Mascara, Lashes, Eyeliner)', 'slug' => 'eye-makeup', 'description' => 'Eye makeup including mascara, lashes, and eyeliner'],
                    ['name' => 'Lip Products', 'slug' => 'lip-products', 'description' => 'Lip products'],
                    ['name' => 'Perfumes & Body Sprays', 'slug' => 'perfumes-body-sprays', 'description' => 'Perfumes and body sprays'],
                    ['name' => 'Makeup Kits & Sets', 'slug' => 'makeup-kits-sets', 'description' => 'Makeup kits and sets'],
                    ['name' => 'Brushes & Beauty Tools', 'slug' => 'brushes-beauty-tools', 'description' => 'Brushes and beauty tools'],
                ]
            ],
            [
                'name' => 'Car Parts & Accessories',
                'slug' => 'car-parts-accessories',
                'description' => 'Car parts and accessories',
                'icon' => 'car-front',
                'is_active' => true,
                'subcategories' => [
                    ['name' => 'Engine Parts', 'slug' => 'engine-parts', 'description' => 'Engine parts'],
                    ['name' => 'Suspension & Brake Systems', 'slug' => 'suspension-brake-systems', 'description' => 'Suspension and brake systems'],
                    ['name' => 'Electrical Components', 'slug' => 'electrical-components', 'description' => 'Electrical components'],
                    ['name' => 'Car Batteries', 'slug' => 'car-batteries', 'description' => 'Car batteries'],
                    ['name' => 'Filters, Oils & Fluids', 'slug' => 'filters-oils-fluids', 'description' => 'Filters, oils, and fluids'],
                    ['name' => 'Interior Accessories', 'slug' => 'interior-accessories', 'description' => 'Interior accessories'],
                    ['name' => 'Exterior Accessories', 'slug' => 'exterior-accessories', 'description' => 'Exterior accessories'],
                ]
            ],
            [
                'name' => 'Motorbike & Tricycle (Keke) Parts',
                'slug' => 'motorbike-tricycle-keke-parts',
                'description' => 'Motorbike and tricycle (Keke) parts',
                'icon' => 'bicycle',
                'is_active' => true,
                'subcategories' => [
                    ['name' => 'Engine & Transmission Parts', 'slug' => 'engine-transmission-parts', 'description' => 'Engine and transmission parts'],
                    ['name' => 'Electrical Parts', 'slug' => 'electrical-parts', 'description' => 'Electrical parts'],
                    ['name' => 'Tires & Tubes', 'slug' => 'tires-tubes', 'description' => 'Tires and tubes'],
                    ['name' => 'Body Parts', 'slug' => 'body-parts', 'description' => 'Body parts'],
                    ['name' => 'Accessories', 'slug' => 'motorbike-accessories', 'description' => 'Motorbike and tricycle accessories'],
                ]
            ],
            [
                'name' => 'Wholesale & Bulk Goods',
                'slug' => 'wholesale-bulk-goods',
                'description' => 'Wholesale and bulk goods',
                'icon' => 'box-seam-fill',
                'is_active' => true,
                'subcategories' => [
                    ['name' => 'Cartons of Soaps & Creams', 'slug' => 'cartons-soaps-creams', 'description' => 'Cartons of soaps and creams'],
                    ['name' => 'Bulk Cosmetics', 'slug' => 'bulk-cosmetics', 'description' => 'Bulk cosmetics'],
                    ['name' => 'Salon Supplies (Wholesale)', 'slug' => 'salon-supplies-wholesale', 'description' => 'Salon supplies (wholesale)'],
                    ['name' => 'Supermarket Stock Items', 'slug' => 'supermarket-stock-items', 'description' => 'Supermarket stock items'],
                    ['name' => 'Importer Clearance Goods', 'slug' => 'importer-clearance-goods', 'description' => 'Importer clearance goods'],
                ]
            ],
            [
                'name' => 'Packaging & Business Supplies',
                'slug' => 'packaging-business-supplies',
                'description' => 'Packaging and business supplies',
                'icon' => 'box',
                'is_active' => true,
                'subcategories' => [
                    ['name' => 'Plastic Containers & Bottles', 'slug' => 'plastic-containers-bottles', 'description' => 'Plastic containers and bottles'],
                    ['name' => 'Nylon, Wraps & Packaging Bags', 'slug' => 'nylon-wraps-packaging-bags', 'description' => 'Nylon, wraps, and packaging bags'],
                    ['name' => 'Labels & Stickers', 'slug' => 'labels-stickers', 'description' => 'Labels and stickers'],
                    ['name' => 'Cosmetic Packaging', 'slug' => 'cosmetic-packaging', 'description' => 'Cosmetic packaging'],
                    ['name' => 'Storage & Transport Containers', 'slug' => 'storage-transport-containers', 'description' => 'Storage and transport containers'],
                ]
            ],
            [
                'name' => 'Electronics & Phone Accessories',
                'slug' => 'electronics-phone-accessories',
                'description' => 'Electronics and phone accessories',
                'icon' => 'phone',
                'is_active' => true,
                'subcategories' => [
                    ['name' => 'Chargers & Cables', 'slug' => 'chargers-cables', 'description' => 'Chargers and cables'],
                    ['name' => 'Earphones & Headsets', 'slug' => 'earphones-headsets', 'description' => 'Earphones and headsets'],
                    ['name' => 'Power Banks', 'slug' => 'power-banks', 'description' => 'Power banks'],
                    ['name' => 'Small Home Appliances', 'slug' => 'small-home-appliances', 'description' => 'Small home appliances'],
                    ['name' => 'Extension Boxes', 'slug' => 'extension-boxes', 'description' => 'Extension boxes'],
                ]
            ],
            [
                'name' => 'Household & Home Care Products',
                'slug' => 'household-home-care-products',
                'description' => 'Household and home care products',
                'icon' => 'house',
                'is_active' => true,
                'subcategories' => [
                    ['name' => 'Cleaning Supplies', 'slug' => 'cleaning-supplies', 'description' => 'Cleaning supplies'],
                    ['name' => 'Air Fresheners', 'slug' => 'air-fresheners', 'description' => 'Air fresheners'],
                    ['name' => 'Insecticides & Pest Control', 'slug' => 'insecticides-pest-control', 'description' => 'Insecticides and pest control'],
                    ['name' => 'Kitchen Accessories', 'slug' => 'kitchen-accessories', 'description' => 'Kitchen accessories'],
                    ['name' => 'Storage Products', 'slug' => 'storage-products', 'description' => 'Storage products'],
                ]
            ],
            [
                'name' => 'Herbal, Wellness & Natural Products',
                'slug' => 'herbal-wellness-natural-products',
                'description' => 'Herbal, wellness, and natural products',
                'icon' => 'flower1',
                'is_active' => true,
                'subcategories' => [
                    ['name' => 'Herbal Mixtures', 'slug' => 'herbal-mixtures', 'description' => 'Herbal mixtures'],
                    ['name' => 'Natural Oils', 'slug' => 'natural-oils', 'description' => 'Natural oils'],
                    ['name' => 'Supplements', 'slug' => 'supplements', 'description' => 'Supplements'],
                    ['name' => 'Traditional Health Products', 'slug' => 'traditional-health-products', 'description' => 'Traditional health products'],
                ]
            ],
            [
                'name' => 'Electric Mobility (Verified Vendors Only)',
                'slug' => 'electric-mobility-verified-vendors',
                'description' => 'Electric mobility products (verified vendors only)',
                'icon' => 'lightning-fill',
                'is_active' => true,
                'subcategories' => [
                    ['name' => 'Electric Scooters', 'slug' => 'electric-scooters', 'description' => 'Electric scooters'],
                    ['name' => 'Electric Bicycles', 'slug' => 'electric-bicycles', 'description' => 'Electric bicycles'],
                    ['name' => 'EV Chargers', 'slug' => 'ev-chargers', 'description' => 'EV chargers'],
                    ['name' => 'EV Accessories', 'slug' => 'ev-accessories', 'description' => 'EV accessories'],
                ]
            ],
        ];

        foreach ($categories as $categoryData) {
            // Check if parent category exists
            $parent = ProductCategory::where('slug', $categoryData['slug'])->first();
            
            if (!$parent) {
                $parent = ProductCategory::create([
                    'name' => $categoryData['name'],
                    'slug' => $categoryData['slug'],
                    'description' => $categoryData['description'],
                    'icon' => $categoryData['icon'],
                    'is_active' => $categoryData['is_active'],
                    'created_by' => $admin->id,
                ]);
            }

            // Create subcategories
            if (isset($categoryData['subcategories'])) {
                foreach ($categoryData['subcategories'] as $subcategoryData) {
                    $existingSub = ProductCategory::where('slug', $subcategoryData['slug'])->first();
                    
                    if (!$existingSub) {
                        ProductCategory::create([
                            'name' => $subcategoryData['name'],
                            'slug' => $subcategoryData['slug'],
                            'description' => $subcategoryData['description'] ?? null,
                            'icon' => null, // Subcategories don't have icons
                            'parent_id' => $parent->id,
                            'is_active' => true,
                            'created_by' => $admin->id,
                        ]);
                    }
                }
            }
        }
    }
}

