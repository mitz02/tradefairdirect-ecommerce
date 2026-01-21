<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Admin;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create Super Admin if it doesn't exist
        Admin::firstOrCreate(
            ['email' => 'admin@platform.com'],
            [
                'name' => 'Super Admin',
                'email' => 'admin@platform.com',
                'password' => Hash::make('password'),
                'role' => 'super_admin',
                'is_active' => true,
            ]
        );

        $this->command->info('Super Admin created successfully!');
        $this->command->info('Email: admin@platform.com');
        $this->command->info('Password: password');
    }
}
