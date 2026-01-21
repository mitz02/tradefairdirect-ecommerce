<?php

namespace App\Services;

use App\Models\AdminSetting;
use App\Services\PaymentGatewayService;
use Illuminate\Support\Facades\Http;
use Stripe\Stripe;
use Stripe\Checkout\Session;
use Exception;

class PaymentService
{
    /**
     * Get Paystack secret key from database or config
     */
    private function getPaystackSecretKey(): ?string
    {
        // First check database (admin settings)
        $paymentSettings = AdminSetting::getValue('admin_settings_payment', []);
        if (!empty($paymentSettings['paystack_secret_key'])) {
            return $paymentSettings['paystack_secret_key'];
        }
        
        // Fall back to .env config
        return config('services.paystack.secret_key');
    }

    /**
     * Get Paystack public key from database or config
     */
    private function getPaystackPublicKey(): ?string
    {
        // First check database (admin settings)
        $paymentSettings = AdminSetting::getValue('admin_settings_payment', []);
        if (!empty($paymentSettings['paystack_public_key'])) {
            return $paymentSettings['paystack_public_key'];
        }
        
        // Fall back to .env config
        return config('services.paystack.public_key');
    }

    /**
     * Initialize Paystack payment
     */
    public function initializePaystack(array $data): array
    {
        $secretKey = $this->getPaystackSecretKey();
        
        if (empty($secretKey)) {
            return [
                'success' => false,
                'message' => 'Paystack is not configured. Please contact support or configure it in admin settings.',
            ];
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $secretKey,
                'Content-Type' => 'application/json',
            ])->post('https://api.paystack.co/transaction/initialize', [
                'email' => $data['email'],
                'amount' => (int)($data['amount'] * 100), // Convert to kobo (must be integer)
                'reference' => $data['reference'],
                'callback_url' => $data['callback_url'],
                'metadata' => $data['metadata'] ?? [],
            ]);

            if ($response->successful()) {
                $responseData = $response->json();
                
                if (isset($responseData['status']) && $responseData['status'] === true && isset($responseData['data']['authorization_url'])) {
                    return [
                        'success' => true,
                        'authorization_url' => $responseData['data']['authorization_url'],
                        'access_code' => $responseData['data']['access_code'] ?? null,
                        'reference' => $responseData['data']['reference'] ?? $data['reference'],
                    ];
                }
            }

            $errorData = $response->json();
            return [
                'success' => false,
                'message' => $errorData['message'] ?? 'Failed to initialize payment. Please try again.',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Payment initialization error: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Verify Paystack payment
     */
    public function verifyPaystack(string $reference): array
    {
        $secretKey = $this->getPaystackSecretKey();
        
        if (empty($secretKey)) {
            return [
                'success' => false,
                'message' => 'Paystack is not configured. Please contact support.',
            ];
        }

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $secretKey,
        ])->get("https://api.paystack.co/transaction/verify/{$reference}");

        if ($response->successful()) {
            $data = $response->json();
            
            if ($data['status'] && $data['data']['status'] === 'success') {
                return [
                    'success' => true,
                    'amount' => $data['data']['amount'] / 100, // Convert from kobo
                    'currency' => $data['data']['currency'],
                    'reference' => $data['data']['reference'],
                    'metadata' => $data['data']['metadata'] ?? [],
                ];
            }
        }

        return [
            'success' => false,
            'message' => $response->json()['message'] ?? 'Payment verification failed',
        ];
    }

    /**
     * Initialize Stripe payment
     */
    public function initializeStripe(array $data): array
    {
        try {
            Stripe::setApiKey(PaymentGatewayService::getStripeSecretKey());

            $session = Session::create([
                'payment_method_types' => ['card'],
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'usd',
                        'product_data' => [
                            'name' => $data['description'] ?? 'Wallet Funding',
                        ],
                        'unit_amount' => $this->convertNgnToUsdCents($data['amount']),
                    ],
                    'quantity' => 1,
                ]],
                'mode' => 'payment',
                'success_url' => $data['success_url'],
                'cancel_url' => $data['cancel_url'],
                'metadata' => array_merge($data['metadata'] ?? [], [
                    'reference' => $data['reference'],
                    'amount_ngn' => $data['amount'],
                ]),
            ]);

            return [
                'success' => true,
                'session_id' => $session->id,
                'url' => $session->url,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Verify Stripe payment
     */
    public function verifyStripe(string $sessionId): array
    {
        try {
            Stripe::setApiKey(PaymentGatewayService::getStripeSecretKey());

            $session = Session::retrieve($sessionId);

            if ($session->payment_status === 'paid') {
                return [
                    'success' => true,
                    'amount' => $this->convertUsdCentsToNgn($session->amount_total),
                    'currency' => $session->currency,
                    'session_id' => $session->id,
                    'metadata' => $session->metadata->toArray(),
                ];
            }

            return [
                'success' => false,
                'message' => 'Payment not completed',
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Convert NGN to USD cents
     */
    private function convertNgnToUsdCents(float $ngnAmount): int
    {
        $exchangeRate = PaymentGatewayService::getStripeExchangeRate();
        $usdAmount = $ngnAmount / $exchangeRate;
        return (int) round($usdAmount * 100); // Convert to cents
    }

    /**
     * Convert USD cents to NGN
     */
    private function convertUsdCentsToNgn(int $usdCents): float
    {
        $exchangeRate = PaymentGatewayService::getStripeExchangeRate();
        $usdAmount = $usdCents / 100;
        return round($usdAmount * $exchangeRate, 2);
    }
}

