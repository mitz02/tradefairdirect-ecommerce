<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class BuyerSeeder extends Seeder
{
    /**
     * Run the database seeder.
     */
    public function run(): void
    {
        $buyers = [
            [
                'name' => 'John Doe',
                'email' => 'buyer@test.com',
            ],
            [
                'name' => 'Jane Smith',
                'email' => 'jane@test.com',
            ],
            [
                'name' => 'Mike Johnson',
                'email' => 'mike@test.com',
            ],
        ];

        foreach ($buyers as $buyer) {
            User::create([
                'name' => $buyer['name'],
                'email' => $buyer['email'],
                'password' => Hash::make('password'),
                'role' => 'customer',
                'email_verified_at' => now(),
            ]);

            $this->command->info("✓ Created buyer: {$buyer['name']} ({$buyer['email']})");
        }

        $this->command->info('');
        $this->command->info('All buyer accounts use password: password');
    }
}

