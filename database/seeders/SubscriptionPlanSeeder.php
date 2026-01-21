<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SubscriptionPlan;

class SubscriptionPlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Basic Vendor Plan',
                'slug' => 'basic',
                'description' => 'Perfect for small vendors just getting started',
                'price' => 9.99,
                'period' => 'monthly',
                'product_limit' => 100,
                'advanced_analytics' => false,
                'priority_support' => false,
                'custom_themes' => false,
                'dedicated_manager' => false,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Pro Vendor Plan',
                'slug' => 'pro',
                'description' => 'Ideal for growing businesses with more products',
                'price' => 29.99,
                'period' => 'monthly',
                'product_limit' => null, // unlimited
                'advanced_analytics' => true,
                'priority_support' => true,
                'custom_themes' => true,
                'dedicated_manager' => false,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Enterprise Vendor Plan',
                'slug' => 'enterprise',
                'description' => 'For large businesses with advanced needs',
                'price' => 99.99,
                'period' => 'monthly',
                'product_limit' => null, // unlimited
                'advanced_analytics' => true,
                'priority_support' => true,
                'custom_themes' => true,
                'dedicated_manager' => true,
                'is_active' => true,
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::updateOrCreate(
                ['slug' => $plan['slug']],
                $plan
            );
        }
    }
}
