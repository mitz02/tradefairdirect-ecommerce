<?php

namespace App\Services\Vendor;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Support\Facades\DB;

class VendorRegistrationService
{
    /**
     * Register a new vendor
     */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data) {
            // Create user account with vendor role
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'phone' => $data['phone'] ?? null,
                'role' => 'vendor',
                'store_name' => $data['store_name'],
                'store_description' => $data['store_description'] ?? null,
            ]);

            // Create vendor profile
            Vendor::create([
                'user_id' => $user->id,
                'store_name' => $data['store_name'],
                'store_description' => $data['store_description'] ?? null,
                'status' => 'active',
                'is_verified' => false,
                'wallet_balance' => 0,
            ]);

            return $user;
        });
    }

    /**
     * Verify vendor email
     */
    public function verifyEmail(User $user): void
    {
        $user->update([
            'email_verified_at' => now(),
        ]);
    }
}
