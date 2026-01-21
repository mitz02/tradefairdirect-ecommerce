<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Support\Facades\Hash;

class VendorSeeder extends Seeder
{
    /**
     * Run the database seeder.
     */
    public function run(): void
    {
        // Create Test Vendor 1 with Default Theme
        $user1 = User::create([
            'name' => 'Test Vendor Store',
            'email' => 'vendor@test.com',
            'password' => Hash::make('password'),
            'role' => 'vendor',
            'email_verified_at' => now(),
        ]);

        Vendor::create([
            'user_id' => $user1->id,
            'store_name' => 'Tech Haven Store',
            'store_slug' => 'tech-haven',
            'store_description' => 'Your one-stop shop for the latest technology and electronics',
            'store_design' => 'default',
            'accent_color' => '#F68B1E',
            'business_registration_number' => 'BN2024001',
            'tax_id' => 'TAX2024001',
            'status' => 'active',
            'is_verified' => true,
        ]);

        $this->command->info('✓ Tech Haven Store created - vendor@test.com');

        // Create Eco Fresh Vendor
        $user2 = User::create([
            'name' => 'Fresh Organic Owner',
            'email' => 'eco@test.com',
            'password' => Hash::make('password'),
            'role' => 'vendor',
            'email_verified_at' => now(),
        ]);

        Vendor::create([
            'user_id' => $user2->id,
            'store_name' => 'Fresh Organic Market',
            'store_slug' => 'fresh-organic',
            'store_description' => 'Premium organic fruits, vegetables and healthy food products',
            'store_design' => 'eco_fresh',
            'accent_color' => '#82C43C',
            'business_registration_number' => 'BN2024002',
            'tax_id' => 'TAX2024002',
            'status' => 'active',
            'is_verified' => true,
        ]);

        $this->command->info('✓ Fresh Organic Market created - eco@test.com');

        // Create Fashion Vendor
        $user3 = User::create([
            'name' => 'Fashion Store Owner',
            'email' => 'fashion@test.com',
            'password' => Hash::make('password'),
            'role' => 'vendor',
            'email_verified_at' => now(),
        ]);

        Vendor::create([
            'user_id' => $user3->id,
            'store_name' => 'Trendy Fashion Hub',
            'store_slug' => 'trendy-fashion',
            'store_description' => 'Latest fashion trends and stylish clothing for everyone',
            'store_design' => 'default',
            'accent_color' => '#EC4899',
            'business_registration_number' => 'BN2024003',
            'tax_id' => 'TAX2024003',
            'status' => 'active',
            'is_verified' => true,
        ]);

        $this->command->info('✓ Trendy Fashion Hub created - fashion@test.com');
        
        $this->command->info('');
        $this->command->info('All vendor accounts use password: password');
    }
}

