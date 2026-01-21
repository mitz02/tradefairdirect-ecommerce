<?php

namespace App\Services\Logistics;

use App\Models\Logistics\LogisticsOtpVerification;
use Carbon\Carbon;

class LogisticsOtpService
{
    /**
     * Generate and send OTP
     */
    public function generateOtp(string $phone, ?string $email = null, string $type = 'registration'): string
    {
        // Generate 6-digit OTP
        $otp = str_pad((string) rand(0, 999999), 6, '0', STR_PAD_LEFT);

        // Delete old OTPs for this phone/email
        LogisticsOtpVerification::where('phone', $phone)
            ->orWhere('email', $email)
            ->where('is_verified', false)
            ->delete();

        // Create new OTP record
        LogisticsOtpVerification::create([
            'phone' => $phone,
            'email' => $email,
            'otp' => $otp,
            'type' => $type,
            'expires_at' => Carbon::now()->addMinutes(10), // OTP expires in 10 minutes
        ]);

        // TODO: Send OTP via SMS/Email using LogisticsSmsService
        // For now, we'll just return it (in production, remove this)
        
        return $otp;
    }

    /**
     * Verify OTP
     */
    public function verifyOtp(string $phone, string $otp, ?string $email = null): bool
    {
        $otpRecord = LogisticsOtpVerification::where('phone', $phone)
            ->when($email, function ($query) use ($email) {
                return $query->orWhere('email', $email);
            })
            ->where('otp', $otp)
            ->where('is_verified', false)
            ->where('expires_at', '>', Carbon::now())
            ->first();

        if (!$otpRecord) {
            // Increment attempts if record exists but expired or wrong
            $failedRecord = LogisticsOtpVerification::where('phone', $phone)
                ->where('otp', '!=', $otp)
                ->where('is_verified', false)
                ->first();
            
            if ($failedRecord) {
                $failedRecord->increment('attempts');
            }
            
            return false;
        }

        // Mark as verified
        $otpRecord->update([
            'is_verified' => true,
            'verified_at' => Carbon::now(),
        ]);

        return true;
    }

    /**
     * Check if OTP exists and is valid
     */
    public function isValidOtp(string $phone, string $otp): bool
    {
        return LogisticsOtpVerification::where('phone', $phone)
            ->where('otp', $otp)
            ->where('is_verified', false)
            ->where('expires_at', '>', Carbon::now())
            ->exists();
    }
}

