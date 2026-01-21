<?php

namespace App\Services\Logistics;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LogisticsSmsService
{
    protected string $apiKey;
    protected string $apiUrl;

    public function __construct()
    {
        // Get KudiSMS credentials from config
        $this->apiKey = config('services.kudisms.api_key', env('KUDISMS_API_KEY', ''));
        $this->apiUrl = config('services.kudisms.api_url', env('KUDISMS_API_URL', 'https://kudisms.net/api/'));
    }

    /**
     * Send SMS via KudiSMS API
     */
    public function sendSms(string $phone, string $message): bool
    {
        try {
            // Format phone number (ensure it starts with country code)
            $phone = $this->formatPhoneNumber($phone);

            $response = Http::post($this->apiUrl . 'send', [
                'api_key' => $this->apiKey,
                'to' => $phone,
                'message' => $message,
                'sender_id' => config('services.kudisms.sender_id', env('KUDISMS_SENDER_ID', 'LOGISTICS')),
            ]);

            if ($response->successful()) {
                Log::info('SMS sent successfully', [
                    'phone' => $phone,
                    'response' => $response->json(),
                ]);
                return true;
            }

            Log::error('SMS sending failed', [
                'phone' => $phone,
                'response' => $response->json(),
            ]);

            return false;
        } catch (\Exception $e) {
            Log::error('SMS service error', [
                'phone' => $phone,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Send OTP SMS
     */
    public function sendOtp(string $phone, string $otp): bool
    {
        $message = "Your logistics registration OTP is: {$otp}. Valid for 10 minutes. Do not share this code.";
        return $this->sendSms($phone, $message);
    }

    /**
     * Send order notification SMS
     */
    public function sendOrderNotification(string $phone, string $orderNumber, string $pickupLocation): bool
    {
        $message = "New delivery order #{$orderNumber} available! Pickup: {$pickupLocation}. Login to accept.";
        return $this->sendSms($phone, $message);
    }

    /**
     * Format phone number to include country code
     */
    protected function formatPhoneNumber(string $phone): string
    {
        // Remove any non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);

        // If doesn't start with country code, add Nigeria code (234)
        if (!str_starts_with($phone, '234')) {
            // Remove leading 0 if present
            if (str_starts_with($phone, '0')) {
                $phone = substr($phone, 1);
            }
            $phone = '234' . $phone;
        }

        return $phone;
    }
}

