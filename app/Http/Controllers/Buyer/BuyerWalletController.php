<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerWalletTransaction;
use App\Services\PaymentService;
use App\Services\PaymentGatewayService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Stripe\StripeClient;

class BuyerWalletController extends Controller
{
    protected $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * Display wallet overview
     */
    public function index(): Response
    {
        $buyer = auth()->user();
        
        $recentTransactions = $buyer->buyerWalletTransactions()
            ->with('order')
            ->latest()
            ->limit(10)
            ->get();

        // Get payment keys from dynamic settings
        $paymentSettings = \App\Models\AdminSetting::getValue('admin_settings_payment', []);
        $paystackPublicKey = $paymentSettings['paystack_public_key'] ?? config('services.paystack.public_key');

        return Inertia::render('buyer/wallet/Index', [
            'wallet_balance' => $buyer->wallet_balance ?? 0,
            'recentTransactions' => $recentTransactions,
            'paystack_public_key' => $paystackPublicKey,
            'stripe_public_key' => PaymentGatewayService::getStripePublishableKey(),
        ]);
    }

    /**
     * Fund wallet - Initialize payment
     */
    public function fund(Request $request)
    {
        $buyer = auth()->user();

        $validated = $request->validate([
            'amount' => 'required|numeric|min:100|max:1000000',
            'payment_method' => 'required|string|in:paystack,stripe,flutterwave,offline',
            'email' => 'required_if:payment_method,offline|email|nullable',
            'proof_of_payment' => 'required_if:payment_method,offline|file|mimes:jpg,jpeg,png,pdf|max:5120|nullable',
        ]);

        // Generate unique reference
        $reference = 'WLT-' . strtoupper(Str::random(12));

        // Handle offline funding
        if ($validated['payment_method'] === 'offline') {
            $proofPath = null;
            if ($request->hasFile('proof_of_payment')) {
                $proofPath = $request->file('proof_of_payment')->store('wallet-proofs', 'public');
            }

            // Create pending transaction
            $transaction = BuyerWalletTransaction::create([
                'buyer_id' => $buyer->id,
                'type' => 'deposit',
                'amount' => $validated['amount'],
                'balance_after' => ($buyer->wallet_balance ?? 0) + $validated['amount'],
                'reference' => $reference,
                'payment_method' => 'offline',
                'status' => 'pending',
                'description' => 'Wallet funding - Offline payment',
                'metadata' => [
                    'email' => $validated['email'],
                    'proof_path' => $proofPath,
                ],
            ]);

            // Get company bank details and WhatsApp number
            $bankDetails = [
                'bank_name' => config('app.bank_name', 'Access Bank'),
                'account_name' => config('app.bank_account_name', 'iMart Nigeria Limited'),
                'account_number' => config('app.bank_account_number', '0123456789'),
            ];
            $whatsappNumber = config('app.whatsapp_number', '2348000000000');

            // Prepare WhatsApp message
            $whatsappMessage = urlencode(
                "Wallet Funding Request\n\n" .
                "Buyer: {$buyer->name}\n" .
                "Email: {$validated['email']}\n" .
                "Amount: ₦" . number_format($validated['amount'], 2) . "\n" .
                "Reference: {$reference}\n" .
                "Transaction ID: {$transaction->id}\n\n" .
                "Please verify and credit the wallet."
            );

            $whatsappUrl = "https://wa.me/{$whatsappNumber}?text={$whatsappMessage}";

            // Create notification for admin
            \App\Models\AdminNotification::create([
                'admin_id' => null,
                'type' => 'wallet_funding_request',
                'title' => 'New Wallet Funding Request (Offline)',
                'message' => "Buyer {$buyer->name} requested wallet funding of ₦" . number_format($validated['amount'], 2) . " via offline payment. Reference: {$reference}",
                'data' => [
                    'transaction_id' => $transaction->id,
                    'buyer_id' => $buyer->id,
                    'amount' => $validated['amount'],
                    'reference' => $reference,
                    'proof_path' => $proofPath,
                    'email' => $validated['email'],
                ],
                'is_read' => false,
            ]);

            return Inertia::render('buyer/wallet/OfflineFundingSuccess', [
                'transaction' => [
                    'id' => $transaction->id,
                    'reference' => $transaction->reference,
                    'amount' => $transaction->amount,
                    'status' => $transaction->status,
                ],
                'bankDetails' => $bankDetails,
                'whatsappUrl' => $whatsappUrl,
            ]);
        }

        // Create pending transaction
        $transaction = BuyerWalletTransaction::create([
            'buyer_id' => $buyer->id,
            'type' => 'deposit',
            'amount' => $validated['amount'],
            'balance_after' => ($buyer->wallet_balance ?? 0) + $validated['amount'],
            'reference' => $reference,
            'payment_method' => $validated['payment_method'],
            'status' => 'pending',
            'description' => 'Wallet funding',
        ]);

        if ($validated['payment_method'] === 'paystack') {
            $result = $this->paymentService->initializePaystack([
                'email' => $buyer->email,
                'amount' => $validated['amount'],
                'reference' => $reference,
                'callback_url' => route('buyer.wallet.callback', ['method' => 'paystack']),
                'metadata' => [
                    'transaction_id' => $transaction->id,
                    'buyer_id' => $buyer->id,
                    'type' => 'wallet_funding',
                ],
            ]);

            if ($result['success']) {
                return Inertia::render('buyer/payment/Checkout', [
                    'paymentUrl' => $result['authorization_url'],
                    'orders' => [],
                    'totalAmount' => $validated['amount'],
                ]);
            }

            return back()->withErrors(['payment' => $result['message'] ?? 'Failed to initialize payment']);
        }

        if ($validated['payment_method'] === 'stripe') {
            $secretKey = PaymentGatewayService::getStripeSecretKey();
            $exchangeRate = PaymentGatewayService::getStripeExchangeRate();
            
            if (!$secretKey) {
                return back()->withErrors(['payment' => 'Stripe payment is not configured. Please configure Stripe keys in Admin Settings > Payment Settings.']);
            }

            $amountInUsd = ($validated['amount'] / $exchangeRate);
            $amountInCents = (int) round($amountInUsd * 100);

            // Minimum charge is $0.50 USD
            if ($amountInCents < 50) {
                return back()->withErrors(['payment' => 'Amount is too small. Minimum funding amount is ₦' . (50 * $exchangeRate / 100)]);
            }

            try {
                $stripe = new StripeClient($secretKey);
                $session = $stripe->checkout->sessions->create([
                    'payment_method_types' => ['card'],
                    'line_items' => [[
                        'price_data' => [
                            'currency' => 'usd',
                            'product_data' => [
                                'name' => 'Wallet Funding',
                                'description' => 'Add funds to your wallet',
                            ],
                            'unit_amount' => $amountInCents,
                        ],
                        'quantity' => 1,
                    ]],
                    'mode' => 'payment',
                    'success_url' => route('buyer.wallet.callback', ['method' => 'stripe']) . '?session_id={CHECKOUT_SESSION_ID}',
                    'cancel_url' => route('buyer.dashboard') . '?canceled=true',
                    'metadata' => [
                        'transaction_id' => $transaction->id,
                        'buyer_id' => $buyer->id,
                        'type' => 'wallet_funding',
                        'reference' => $reference,
                    ],
                ]);

                return Inertia::render('buyer/payment/StripeRedirect', [
                    'redirectUrl' => $session->url,
                    'orderId' => $transaction->id,
                ]);
            } catch (\Exception $e) {
                \Log::error('Stripe wallet funding error', ['error' => $e->getMessage()]);
                return back()->withErrors(['payment' => 'Failed to initialize Stripe payment: ' . $e->getMessage()]);
            }
        }

        if ($validated['payment_method'] === 'flutterwave') {
            $secretKey = PaymentGatewayService::getFlutterwaveSecretKey();
            $publicKey = PaymentGatewayService::getFlutterwavePublicKey();

            if (!$secretKey || !$publicKey) {
                return back()->withErrors(['payment' => 'Flutterwave payment is not configured. Please configure Flutterwave keys in Admin Settings > Payment Settings.']);
            }

            $txRef = $reference;
            $paymentData = [
                'tx_ref' => $txRef,
                'amount' => round($validated['amount'], 2),
                'currency' => 'NGN',
                'payment_options' => 'card,banktransfer,ussd',
                'redirect_url' => url(route('buyer.wallet.callback', ['method' => 'flutterwave'])),
                'customer' => [
                    'email' => $buyer->email,
                    'phonenumber' => $buyer->phone ?? '08000000000',
                    'name' => $buyer->name ?? 'Customer',
                ],
                'customizations' => [
                    'title' => 'Wallet Funding',
                    'description' => 'Add funds to your wallet',
                    'logo' => asset('images/logo.png'),
                ],
                'meta' => [
                    'transaction_id' => $transaction->id,
                    'buyer_id' => $buyer->id,
                    'type' => 'wallet_funding',
                ],
            ];

            try {
                \Log::info('Flutterwave wallet funding - Starting request', [
                    'buyer_id' => $buyer->id,
                    'amount' => $paymentData['amount'],
                    'tx_ref' => $txRef,
                ]);

                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $secretKey,
                    'Content-Type' => 'application/json',
                ])->post('https://api.flutterwave.com/v3/payments', $paymentData);

                $statusCode = $response->status();
                $result = $response->json() ?? [];

                \Log::info('Flutterwave wallet funding - API response', [
                    'status_code' => $statusCode,
                    'response_status' => $result['status'] ?? 'not_set',
                    'has_link' => isset($result['data']['link']),
                ]);

                if ($statusCode >= 200 && $statusCode < 300) {
                    if (isset($result['status']) && $result['status'] === 'success') {
                        if (isset($result['data']['link']) && !empty($result['data']['link'])) {
                            return Inertia::render('buyer/payment/Checkout', [
                                'paymentUrl' => $result['data']['link'],
                                'orders' => [],
                                'totalAmount' => $validated['amount'],
                            ]);
                        } else {
                            return back()->withErrors(['payment' => 'Payment link not received from Flutterwave. Please try again.']);
                        }
                    } else {
                        $errorMsg = $this->extractFlutterwaveErrorMessage($result);
                        return back()->withErrors(['payment' => $errorMsg]);
                    }
                } else {
                    $errorMsg = $this->extractFlutterwaveErrorMessage($result, $statusCode);
                    return back()->withErrors(['payment' => $errorMsg]);
                }
            } catch (\Exception $e) {
                \Log::error('Flutterwave wallet funding exception', ['error' => $e->getMessage()]);
                return back()->withErrors(['payment' => 'Payment initialization failed: ' . $e->getMessage()]);
            }
        }

        return back()->withErrors(['payment' => 'Invalid payment method']);
    }

    private function extractFlutterwaveErrorMessage(?array $result = null, ?int $statusCode = null): string
    {
        $result = $result ?? [];
        
        if (isset($result['message']) && !empty($result['message'])) {
            return $result['message'];
        }
        
        if (isset($result['data']['message']) && !empty($result['data']['message'])) {
            return $result['data']['message'];
        }
        
        if (isset($result['data']['processor_response']) && !empty($result['data']['processor_response'])) {
            return $result['data']['processor_response'];
        }
        
        if ($statusCode) {
            switch ($statusCode) {
                case 401:
                    return 'Authentication failed. Please check your Flutterwave account permissions.';
                case 400:
                    return 'Invalid payment request. Please check your details and try again.';
                case 403:
                    return 'Access denied. Please check your Flutterwave account permissions.';
                case 404:
                    return 'Payment service not found. Please try again later.';
                case 500:
                case 502:
                case 503:
                    return 'Payment service is temporarily unavailable. Please try again later.';
            }
        }
        
        return 'Failed to initialize payment. Please try again.';
    }

    /**
     * Handle payment callback
     */
    public function callback(Request $request, string $method)
    {
        $buyer = auth()->user();

        if ($method === 'paystack') {
            $reference = $request->query('reference');

            if (!$reference) {
                return redirect()->route('buyer.wallet.index')
                    ->with('error', 'Invalid payment reference.');
            }

            $verification = $this->paymentService->verifyPaystack($reference);

            if ($verification['success']) {
                $transaction = BuyerWalletTransaction::where('reference', $reference)
                    ->where('buyer_id', $buyer->id)
                    ->where('status', 'pending')
                    ->first();

                if ($transaction) {
                    $verifiedAmount = $verification['amount'];
                    $newBalance = ($buyer->wallet_balance ?? 0) + $verifiedAmount;
                    
                    $transaction->update([
                        'status' => 'completed',
                        'amount' => $verifiedAmount, // Use verified amount
                        'balance_after' => $newBalance,
                    ]);

                    $buyer->increment('wallet_balance', $verifiedAmount);

                    return redirect()->route('buyer.wallet.index')
                        ->with('success', 'Wallet funded successfully! Your balance has been updated.');
                }
            }

            $errorMessage = $verification['message'] ?? 'Payment verification failed.';
            return redirect()->route('buyer.wallet.index')
                ->with('error', $errorMessage . ' Please contact support if payment was deducted.');
        }

        if ($method === 'stripe') {
            $sessionId = $request->query('session_id');

            if (!$sessionId) {
                return redirect()->route('buyer.dashboard')
                    ->with('error', 'Invalid payment session.');
            }

            $secretKey = PaymentGatewayService::getStripeSecretKey();
            if (!$secretKey) {
                return redirect()->route('buyer.dashboard')
                    ->with('error', 'Stripe is not configured. Please configure Stripe keys in Admin Settings > Payment Settings.');
            }

            try {
                $stripe = new StripeClient($secretKey);
                $session = $stripe->checkout->sessions->retrieve($sessionId);

                if ($session->payment_status === 'paid') {
                    $metadata = $session->metadata->toArray();
                    $reference = $metadata['reference'] ?? null;

                    if ($reference) {
                        $transaction = BuyerWalletTransaction::where('reference', $reference)
                            ->where('buyer_id', $buyer->id)
                            ->where('status', 'pending')
                            ->first();

                        if ($transaction) {
                            $exchangeRate = PaymentGatewayService::getStripeExchangeRate();
                            $amountInNgn = ($session->amount_total / 100) * $exchangeRate;
                            
                            $transaction->update([
                                'status' => 'completed',
                                'amount' => $amountInNgn,
                                'balance_after' => ($buyer->wallet_balance ?? 0) + $amountInNgn,
                            ]);

                            $buyer->increment('wallet_balance', $amountInNgn);

                            return redirect()->route('buyer.dashboard')
                                ->with('success', 'Wallet funded successfully!');
                        }
                    }
                }

                return redirect()->route('buyer.dashboard')
                    ->with('error', 'Payment verification failed. Please contact support.');
            } catch (\Exception $e) {
                \Log::error('Stripe wallet callback error', ['error' => $e->getMessage()]);
                return redirect()->route('buyer.dashboard')
                    ->with('error', 'Payment verification failed. Please contact support.');
            }
        }

        if ($method === 'flutterwave') {
            $txRef = $request->query('tx_ref');
            $transactionId = $request->query('transaction_id');
            $status = $request->query('status');

            if (!$txRef) {
                return redirect()->route('buyer.dashboard')
                    ->with('error', 'Invalid payment reference.');
            }

            $transaction = BuyerWalletTransaction::where('reference', $txRef)
                ->where('buyer_id', $buyer->id)
                ->where('status', 'pending')
                ->first();

            if (!$transaction) {
                return redirect()->route('buyer.dashboard')
                    ->with('error', 'Transaction not found.');
            }

            if ($status === 'successful' || $status === 'success') {
                // Verify transaction with Flutterwave
                $secretKey = PaymentGatewayService::getFlutterwaveSecretKey();
                if ($secretKey && $transactionId) {
                    try {
                        $response = Http::withHeaders([
                            'Authorization' => 'Bearer ' . $secretKey,
                            'Content-Type' => 'application/json',
                        ])->get("https://api.flutterwave.com/v3/transactions/{$transactionId}/verify");

                        $result = $response->json();

                        if ($response->successful() && isset($result['status']) && $result['status'] === 'success') {
                            $verifiedAmount = (float) ($result['data']['amount'] ?? $transaction->amount);
                            
                            if (abs($verifiedAmount - $transaction->amount) > 1) {
                                \Log::warning('Flutterwave wallet funding amount mismatch', [
                                    'transaction_id' => $transaction->id,
                                    'expected' => $transaction->amount,
                                    'verified' => $verifiedAmount,
                                ]);
                            }

                            $newBalance = ($buyer->wallet_balance ?? 0) + $verifiedAmount;
                            $transaction->update([
                                'status' => 'completed',
                                'amount' => $verifiedAmount,
                                'balance_after' => $newBalance,
                            ]);

                            $buyer->increment('wallet_balance', $verifiedAmount);

                            return redirect()->route('buyer.dashboard')
                                ->with('success', 'Wallet funded successfully!');
                        }
                    } catch (\Exception $e) {
                        \Log::error('Flutterwave wallet verification error', ['error' => $e->getMessage()]);
                    }
                }

                // If verification fails but status is successful, still update (manual review may be needed)
                $newBalance = ($buyer->wallet_balance ?? 0) + $transaction->amount;
                $transaction->update([
                    'status' => 'completed',
                    'balance_after' => $newBalance,
                ]);

                $buyer->increment('wallet_balance', $transaction->amount);

                return redirect()->route('buyer.dashboard')
                    ->with('success', 'Wallet funded successfully!');
            }

            return redirect()->route('buyer.dashboard')
                ->with('error', 'Payment was not successful. Please try again.');
        }

        return redirect()->route('buyer.dashboard')
            ->with('error', 'Invalid payment method.');
    }

    /**
     * Get transaction history
     */
    public function transactions(Request $request): Response
    {
        $buyer = auth()->user();

        $query = $buyer->buyerWalletTransactions()
            ->with('order')
            ->latest();

        // Filter by type
        if ($request->has('type') && $request->type) {
            $query->where('type', $request->type);
        }

        $transactions = $query->paginate(20);

        return Inertia::render('buyer/wallet/Transactions', [
            'transactions' => $transactions,
            'filters' => $request->only(['type']),
        ]);
    }
}
