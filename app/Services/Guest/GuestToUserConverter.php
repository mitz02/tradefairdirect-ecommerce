<?php

namespace App\Services\Guest;

use App\Models\GuestSession;
use App\Models\User;
use App\Models\Buyer\BuyerOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class GuestToUserConverter
{
    /**
     * Convert guest session to user account after successful payment
     */
    public function convertGuestToUser(GuestSession $guestSession, string $email, string $phone, ?string $name = null): ?User
    {
        return DB::transaction(function () use ($guestSession, $email, $phone, $name) {
            // Check if user already exists
            $existingUser = User::where('email', $email)->first();
            
            if ($existingUser) {
                // Attach orders to existing user
                $this->attachOrdersToUser($guestSession, $existingUser);
                
                // Mark session as converted
                $guestSession->update([
                    'converted_to_user' => true,
                    'user_id' => $existingUser->id,
                ]);
                
                // Send order confirmation email
                $this->sendOrderConfirmationEmail($existingUser, $guestSession->orders);

                // Track analytics: Guest → Existing User (order attached)
                $this->trackGuestConversion($guestSession, $existingUser, false);
                
                return $existingUser;
            }
            
            // Create new user account
            $password = Str::random(12); // Generate random password
            $user = User::create([
                'name' => $name ?? $this->extractNameFromEmail($email),
                'email' => $email,
                'phone' => $phone,
                'password' => Hash::make($password),
                'role' => 'customer',
                'email_verified_at' => now(), // Auto-verify since they provided email at checkout
            ]);
            
            // Attach orders to new user
            $this->attachOrdersToUser($guestSession, $user);
            
            // Mark session as converted
            $guestSession->update([
                'converted_to_user' => true,
                'user_id' => $user->id,
            ]);
            
            // Send welcome email with password setup link
            $this->sendWelcomeEmail($user, $password, $guestSession->orders);
            
            Log::info('Guest converted to user', [
                'guest_session_id' => $guestSession->id,
                'user_id' => $user->id,
                'email' => $email,
            ]);

            // Track analytics: Guest → Registered User Conversion
            $this->trackGuestConversion($guestSession, $user, true);
            
            return $user;
        });
    }

    /**
     * Attach guest orders to user
     */
    protected function attachOrdersToUser(GuestSession $guestSession, User $user): void
    {
        $orders = BuyerOrder::where('guest_session_id', $guestSession->id)
            ->whereNull('buyer_id')
            ->get();
        
        foreach ($orders as $order) {
            $order->update([
                'buyer_id' => $user->id,
                'guest_session_id' => null, // Keep for historical tracking but remove foreign key
            ]);
        }
    }

    /**
     * Extract name from email
     */
    protected function extractNameFromEmail(string $email): string
    {
        $parts = explode('@', $email);
        $name = $parts[0];
        return ucfirst(str_replace(['.', '_', '-'], ' ', $name));
    }

    /**
     * Send order confirmation email
     */
    protected function sendOrderConfirmationEmail(User $user, $orders): void
    {
        try {
            // Simple email notification - can be enhanced with proper Mailable classes
            $orderNumbers = $orders->pluck('order_number')->join(', ');
            $message = "Dear {$user->name},\n\n";
            $message .= "Your order(s) {$orderNumbers} has been placed successfully.\n\n";
            $message .= "Thank you for your purchase!\n\n";
            $message .= "Best regards,\n";
            $message .= config('app.name');
            
            Mail::raw($message, function ($mail) use ($user) {
                $mail->to($user->email)
                    ->subject('Order Confirmation - Your Order Has Been Placed');
            });
        } catch (\Exception $e) {
            Log::error('Failed to send order confirmation email', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Send welcome email with password setup
     */
    protected function sendWelcomeEmail(User $user, string $password, $orders): void
    {
        try {
            // Generate password reset token for easy setup
            $token = app('auth.password.broker')->createToken($user);
            $resetLink = route('password.reset', ['token' => $token, 'email' => $user->email]);
            
            $orderNumbers = $orders->pluck('order_number')->join(', ');
            
            $message = "Dear {$user->name},\n\n";
            $message .= "Welcome to " . config('app.name') . "!\n\n";
            $message .= "Your account has been created. Your order(s) {$orderNumbers} has been placed successfully.\n\n";
            $message .= "To complete your account setup, please set a password using this link:\n";
            $message .= "{$resetLink}\n\n";
            $message .= "Or use this temporary password: {$password}\n";
            $message .= "(Please change it after logging in)\n\n";
            $message .= "Thank you for your purchase!\n\n";
            $message .= "Best regards,\n";
            $message .= config('app.name');
            
            Mail::raw($message, function ($mail) use ($user) {
                $mail->to($user->email)
                    ->subject('Welcome! Complete Your Account Setup');
            });
        } catch (\Exception $e) {
            Log::error('Failed to send welcome email', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Track guest conversion analytics
     */
    protected function trackGuestConversion(GuestSession $guestSession, User $user, bool $isNewUser): void
    {
        try {
            // Track conversion metrics
            $metrics = [
                'guest_session_id' => $guestSession->id,
                'user_id' => $user->id,
                'email' => $guestSession->email,
                'is_new_user' => $isNewUser,
                'converted_at' => now(),
                'orders_count' => $guestSession->orders()->count(),
                'total_spent' => $guestSession->orders()->sum('total'),
            ];

            Log::info('Guest conversion tracked', $metrics);

            // You can extend this to store in a dedicated analytics table
            // Example: GuestConversionAnalytics::create($metrics);
        } catch (\Exception $e) {
            Log::error('Failed to track guest conversion', [
                'guest_session_id' => $guestSession->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}

