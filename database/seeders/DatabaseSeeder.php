<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->command->info('🌱 Seeding database...');
        $this->command->info('');
        
        $this->call([
            AdminSeeder::class,
            SubscriptionPlanSeeder::class,
            ProductCategorySeeder::class,
            VendorSeeder::class,
            VendorProductSeeder::class,
            VendorJobSeeder::class,
            BuyerSeeder::class,
        ]);
        
        $this->command->info('');
        $this->command->info('✅ Database seeding completed successfully!');
        $this->command->info('');
        $this->command->info('📋 Login Credentials:');
        $this->command->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        $this->command->info('Admin: admin@platform.com / password');
        $this->command->info('Vendors: vendor@test.com, eco@test.com, fashion@test.com / password');
        $this->command->info('Buyers: buyer@test.com, jane@test.com, mike@test.com / password');
        $this->command->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
    }
}
