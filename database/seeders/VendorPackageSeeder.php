<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\VendorPackage;

class VendorPackageSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            [
                'name' => 'Basic',
                'slug' => 'basic',
                'description' => 'Perfect for small businesses just getting started',
                'monthly_price' => 5000.00,
                'product_limit' => 10,
                'is_active' => true,
                'sort_order' => 1,
                'features' => [
                    'Up to 10 products',
                    'Basic analytics',
                    'Email support',
                ],
            ],
            [
                'name' => 'Professional',
                'slug' => 'professional',
                'description' => 'Ideal for growing businesses with more products',
                'monthly_price' => 15000.00,
                'product_limit' => 50,
                'is_active' => true,
                'sort_order' => 2,
                'features' => [
                    'Up to 50 products',
                    'Advanced analytics',
                    'Priority support',
                    'Featured listings',
                ],
            ],
            [
                'name' => 'Enterprise',
                'slug' => 'enterprise',
                'description' => 'For established businesses with unlimited needs',
                'monthly_price' => 50000.00,
                'product_limit' => 500,
                'is_active' => true,
                'sort_order' => 3,
                'features' => [
                    'Up to 500 products',
                    'Full analytics suite',
                    '24/7 priority support',
                    'Featured listings',
                    'Custom integrations',
                ],
            ],
        ];

        foreach ($packages as $package) {
            VendorPackage::updateOrCreate(
                ['slug' => $package['slug']],
                $package
            );
        }
    }
}
