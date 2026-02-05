<?php

namespace App\Http\Controllers\Guest;

use App\Http\Controllers\Controller;
use App\Models\GuestSession;
use App\Models\Buyer\BuyerOrder;
use App\Services\Guest\GuestToUserConverter;
use App\Services\PaymentGatewayService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Stripe\Stripe;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;

class GuestPaymentController extends Controller
{
    private $publicKey;
    private $secretKey;
    private $encryptionKey;

    public function __construct()
    {
        // Get Flutterwave keys from dynamic settings
        $this->publicKey = PaymentGatewayService::getFlutterwavePublicKey();
        $this->secretKey = PaymentGatewayService::getFlutterwaveSecretKey();
        $this->encryptionKey = PaymentGatewayService::getFlutterwaveEncryptionKey();
        
        // Set Stripe API key from dynamic settings
        Stripe::setApiKey(PaymentGatewayService::getStripeSecretKey());
    }

    /**
     * Initialize payment for guest orders
     */
    public function initialize(Request $request)
    {
        // Accept both GET and POST
        if ($request->isMethod('get')) {
            $request->merge($request->query());
        }

        $validated = $request->validate([
            'order_ids' => 'required|string', // Comma-separated order IDs
            'payment_method' => 'required|string|in:stripe,flutterwave',
            'guest_token' => 'required|string',
            'coupon_code' => 'nullable|string|max:50',
        ]);

        $orderIds = explode(',', $validated['order_ids']);
        $orders = BuyerOrder::with('items')
            ->whereIn('id', $orderIds)
            ->whereNull('buyer_id') // Only guest orders
            ->get();

        if ($orders->isEmpty()) {
            return redirect()->route('guest.cart.index')
                ->withErrors(['payment' => 'Orders not found.']);
        }

        // Verify guest session
        $guestSession = GuestSession::where('guest_token', $validated['guest_token'])
            ->where('expires_at', '>', now())
            ->first();

        if (!$guestSession) {
            return redirect()->route('guest.cart.index')
                ->withErrors(['payment' => 'Invalid session. Please start checkout again.']);
        }

        // Verify all orders belong to this guest token
        foreach ($orders as $order) {
            if ($order->guest_token !== $guestSession->guest_token) {
                return redirect()->route('guest.cart.index')
                    ->withErrors(['payment' => 'Invalid order session.']);
            }
        }

        $paymentMethod = $validated['payment_method'];
        $totalAmount = $orders->sum('total');

        // If Stripe, use Stripe payment
        if ($paymentMethod === 'stripe') {
            return $this->initializeStripe($request, $orders, $guestSession);
        }

        // Flutterwave payment
        if (empty($this->secretKey) || empty($this->publicKey)) {
            return back()->withErrors(['payment' => 'Payment gateway is not configured.']);
        }

        $txRef = 'GUEST-' . strtoupper(Str::random(12)) . '-' . time();

        // Get customer info from first order
        $firstOrder = $orders->first();
        $customerEmail = $firstOrder->guest_email;
        $customerPhone = $firstOrder->guest_phone;
        $customerName = $firstOrder->guest_name ?? 'Guest Customer';

        $paymentData = [
            'tx_ref' => $txRef,
            'amount' => round($totalAmount, 2),
            'currency' => 'NGN',
            'payment_options' => 'card,banktransfer,ussd',
            'redirect_url' => url(route('guest.payment.callback')),
            'customer' => [
                'email' => $customerEmail,
                'phonenumber' => $customerPhone ?? '08000000000',
                'name' => $customerName,
            ],
            'customizations' => [
                'title' => 'Order Payment',
                'description' => 'Guest Order Payment',
                'logo' => asset('images/logo.png'),
            ],
            'meta' => [
                'order_ids' => $validated['order_ids'],
                'guest_token' => $guestSession->guest_token,
            ],
        ];

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->secretKey,
                'Content-Type' => 'application/json',
            ])->post('https://api.flutterwave.com/v3/payments', $paymentData);
            
            $result = $response->json();
            
            $statusCode = $response->status();
            
            if ($statusCode >= 200 && $statusCode < 300) {
                // Check Flutterwave response status
                if (isset($result['status']) && $result['status'] === 'success') {
                    // Check if payment link exists
                    if (isset($result['data']['link']) && !empty($result['data']['link'])) {
                        Log::info('Flutterwave guest payment initialization - Success', [
                            'guest_token' => $guestSession->guest_token,
                            'payment_url' => $result['data']['link'],
                            'total_amount' => $totalAmount,
                        ]);
                        
                        // Store transaction reference
                        foreach ($orders as $order) {
                            $order->update(['transaction_id' => $txRef]);
                        }

                        return Inertia::render('guest/payment/Checkout', [
                            'paymentUrl' => $result['data']['link'],
                            'orders' => $orders->map(function($order) {
                                return [
                                    'id' => $order->id,
                                    'order_number' => $order->order_number,
                                    'total' => $order->total,
                                    'items' => $order->items ?? [],
                                ];
                            }),
                            'totalAmount' => $totalAmount,
                        ]);
                    } else {
                        // Success status but no payment link
                        $errorMsg = 'Payment link not received from Flutterwave. Please try again.';
                        Log::error('Flutterwave guest payment - Missing payment link', [
                            'guest_token' => $guestSession->guest_token,
                            'response' => $result,
                        ]);
                        return back()->withErrors(['payment' => $errorMsg]);
                    }
                } else {
                    // Flutterwave returned error status
                    $errorMsg = $this->extractFlutterwaveErrorMessage($result);
                    Log::error('Flutterwave guest payment - Error status in response', [
                        'guest_token' => $guestSession->guest_token,
                        'response' => $result,
                        'error_message' => $errorMsg,
                    ]);
                    return back()->withErrors(['payment' => $errorMsg]);
                }
            } else {
                // HTTP error (4xx, 5xx)
                $errorMsg = $this->extractFlutterwaveErrorMessage($result, $statusCode);
                Log::error('Flutterwave guest payment - HTTP error', [
                    'guest_token' => $guestSession->guest_token,
                    'status_code' => $statusCode,
                    'response' => $result,
                    'error_message' => $errorMsg,
                ]);
                return back()->withErrors(['payment' => $errorMsg]);
            }
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('Guest payment - Connection error', [
                'guest_token' => $guestSession->guest_token,
                'error' => $e->getMessage(),
            ]);
            return back()->withErrors(['payment' => 'Unable to connect to payment gateway. Please check your internet connection and try again.']);
        } catch (\Illuminate\Http\Client\RequestException $e) {
            Log::error('Guest payment - Request error', [
                'guest_token' => $guestSession->guest_token,
                'error' => $e->getMessage(),
                'response' => $e->response?->json(),
            ]);
            $errorMsg = $this->extractFlutterwaveErrorMessage($e->response?->json() ?? []);
            return back()->withErrors(['payment' => $errorMsg]);
        } catch (\Exception $e) {
            Log::error('Guest payment initialization error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'guest_token' => $guestSession->guest_token,
            ]);
            
            return back()->withErrors(['payment' => 'Payment initialization failed: ' . $e->getMessage()]);
        }
    }

    /**
     * Initialize Stripe payment for guest
     */
    protected function initializeStripe(Request $request, $orders, GuestSession $guestSession)
    {
        try {
            $totalAmount = $orders->sum('total');
            $firstOrder = $orders->first();
            
            // Convert NGN to USD using dynamic exchange rate
            $exchangeRate = PaymentGatewayService::getStripeExchangeRate();
            $totalInUSD = $totalAmount / $exchangeRate;
            $totalInCents = (int) round($totalInUSD * 100);

            $txRef = 'GUEST-STRIPE-' . strtoupper(Str::random(12)) . '-' . time();

            // Store transaction reference
            foreach ($orders as $order) {
                $order->update(['transaction_id' => $txRef]);
            }

            $session = Session::create([
                'payment_method_types' => ['card'],
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'usd',
                        'product_data' => [
                            'name' => 'Guest Order Payment',
                            'description' => 'Total: ' . number_format($totalAmount, 2) . ' NGN',
                        ],
                        'unit_amount' => $totalInCents,
                    ],
                    'quantity' => 1,
                ]],
                'mode' => 'payment',
                'success_url' => route('guest.payment.callback') . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('guest.checkout.index'),
                'customer_email' => $firstOrder->guest_email,
                'metadata' => [
                    'order_ids' => implode(',', $orders->pluck('id')->toArray()),
                    'guest_token' => $guestSession->guest_token,
                    'transaction_ref' => $txRef,
                ],
            ]);

            if ($session && $session->url) {
                return Inertia::render('guest/payment/StripeRedirect', [
                    'redirectUrl' => $session->url,
                    'orderIds' => $orders->pluck('id')->toArray(),
                ]);
            } else {
                throw new \Exception('Failed to create Stripe checkout session.');
            }
        } catch (ApiErrorException $e) {
            Log::error('Stripe guest payment error', [
                'error' => $e->getMessage(),
                'guest_session_id' => $guestSession->session_id,
            ]);
            return back()->withErrors(['payment' => 'Payment initialization failed: ' . $e->getMessage()]);
        } catch (\Exception $e) {
            Log::error('Guest Stripe payment error', [
                'error' => $e->getMessage(),
                'guest_session_id' => $guestSession->session_id,
            ]);
            return back()->withErrors(['payment' => 'Payment initialization failed.']);
        }
    }

    /**
     * Handle payment callback
     */
    public function callback(Request $request)
    {
        // Handle Stripe callback
        $sessionId = $request->query('session_id');
        if ($sessionId) {
            return $this->handleStripeCallback($request, $sessionId);
        }

        // Handle Flutterwave callback
        $txRef = $request->query('tx_ref') ?? $request->input('tx_ref');
        $transactionId = $request->query('transaction_id') ?? $request->input('transaction_id');
        $status = $request->query('status') ?? $request->input('status');

        if ($txRef || $transactionId) {
            return $this->handleFlutterwaveCallback($request, $txRef, $transactionId, $status);
        }

        return redirect()->route('guest.checkout.index')
            ->withErrors(['payment' => 'Invalid payment callback.']);
    }

    /**
     * Handle Stripe callback
     */
    protected function handleStripeCallback(Request $request, string $sessionId)
    {
        try {
            $session = Session::retrieve($sessionId);

            if ($session->payment_status !== 'paid') {
                return redirect()->route('guest.checkout.index')
                    ->withErrors(['payment' => 'Payment was not successful.']);
            }

            $orderIds = explode(',', $session->metadata->order_ids ?? '');
            $guestToken = $session->metadata->guest_token ?? null;

            if (empty($orderIds) || !$guestToken) {
                return redirect()->route('guest.checkout.index')
                    ->withErrors(['payment' => 'Invalid payment session.']);
            }

            $orders = BuyerOrder::whereIn('id', $orderIds)
                ->where('guest_token', $guestToken)
                ->whereNull('buyer_id') // Ensure it's a guest order
                ->get();

            if ($orders->isEmpty()) {
                return redirect()->route('guest.checkout.index')
                    ->withErrors(['payment' => 'Orders not found.']);
            }

            $guestSession = GuestSession::where('guest_token', $guestToken)->first();
            if (!$guestSession) {
                return redirect()->route('guest.checkout.index')
                    ->withErrors(['payment' => 'Invalid session.']);
            }

            // Update orders - mark as paid
            foreach ($orders as $order) {
                if ($order->payment_status !== 'paid') {
                    $order->update([
                        'payment_status' => 'paid',
                        'status' => 'processing',
                        'transaction_id' => $session->id,
                    ]);
                    
                }
            }

            // Clear guest cart
            $cookie = cookie()->forget('guest_cart');
            cookie()->queue($cookie);

            // Regenerate guest token for security after checkout
            $newToken = GuestSession::generateGuestToken();
            $guestSession->update(['guest_token' => $newToken]);
            $tokenCookie = cookie('guest_token', $newToken, 60 * 24 * 30);

            // Send order confirmation emails
            foreach ($orders as $order) {
                $this->sendOrderConfirmationEmail($order);
            }

            return redirect()->route('guest.checkout.success')
                ->cookie($tokenCookie)
                ->with('orders', $orders)
                ->with('success', 'Payment successful! Your order has been placed.');
        } catch (\Exception $e) {
            Log::error('Stripe guest callback error', [
                'error' => $e->getMessage(),
                'session_id' => $sessionId,
            ]);
            
            return redirect()->route('guest.checkout.index')
                ->withErrors(['payment' => 'Payment verification failed.']);
        }
    }

    /**
     * Handle Flutterwave callback
     */
    protected function handleFlutterwaveCallback(Request $request, ?string $txRef, ?string $transactionId, ?string $status)
    {
        $orders = BuyerOrder::where(function ($query) use ($txRef, $transactionId) {
            if ($txRef) {
                $query->where('transaction_id', $txRef);
            }
            if ($transactionId) {
                $query->orWhere('transaction_id', $transactionId);
            }
        })
        ->whereNull('buyer_id')
        ->get();

        if ($orders->isEmpty()) {
            return redirect()->route('guest.checkout.index')
                ->withErrors(['payment' => 'Orders not found.']);
        }

        $guestSession = $orders->first()->guestSession;
        if (!$guestSession) {
            return redirect()->route('guest.checkout.index')
                ->withErrors(['payment' => 'Invalid session.']);
        }

        // Verify payment with Flutterwave
        if ($status === 'successful' || $status === 'success') {
            try {
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $this->secretKey,
                ])->get("https://api.flutterwave.com/v3/transactions/{$transactionId}/verify");

                $result = $response->json();

                if ($response->successful() && 
                    isset($result['status']) && 
                    $result['status'] === 'success' &&
                    isset($result['data']['status']) &&
                    $result['data']['status'] === 'successful') {
                    
                    // Update orders - mark as paid
                    foreach ($orders as $order) {
                        if ($order->payment_status !== 'paid') {
                            $order->update([
                                'payment_status' => 'paid',
                                'status' => 'processing',
                                'transaction_id' => $transactionId ?? $txRef,
                            ]);
                        }
                    }

                    // Clear guest cart
                    $cookie = cookie()->forget('guest_cart');
                    cookie()->queue($cookie);

                    // Regenerate guest token for security after checkout
                    $newToken = GuestSession::generateGuestToken();
                    $guestSession->update(['guest_token' => $newToken]);
                    $tokenCookie = cookie('guest_token', $newToken, 60 * 24 * 30);

                    // Send order confirmation emails
                    foreach ($orders as $order) {
                        $this->sendOrderConfirmationEmail($order);
                    }

                    return redirect()->route('guest.checkout.success')
                        ->cookie($tokenCookie)
                        ->with('orders', $orders)
                        ->with('success', 'Payment successful! Your order has been placed.');
                }
            } catch (\Exception $e) {
                Log::error('Flutterwave guest callback verification error', [
                    'error' => $e->getMessage(),
                    'tx_ref' => $txRef,
                    'transaction_id' => $transactionId,
                ]);
            }
        }

        return redirect()->route('guest.checkout.index')
            ->withErrors(['payment' => 'Payment verification failed.']);
    }

    /**
     * Handle payment webhook
     */
    public function webhook(Request $request)
    {
        $data = $request->all();
        Log::info('Guest Payment Webhook', $data);

        if (isset($data['data']['tx_ref'])) {
            $txRef = $data['data']['tx_ref'];
            $status = $data['data']['status'] ?? null;
            
            $orders = BuyerOrder::where('transaction_id', $txRef)
                ->whereNull('buyer_id')
                ->get();
            
            if ($orders->isNotEmpty() && $status === 'successful') {
                foreach ($orders as $order) {
                    if ($order->payment_status !== 'paid') {
                        $order->update([
                            'payment_status' => 'paid',
                            'status' => 'processing',
                            'transaction_id' => $data['data']['id'] ?? $txRef,
                        ]);
                        
                    }
                }

                // Convert guest to user
                $guestSession = $orders->first()->guestSession;
                if ($guestSession) {
                    $converter = new GuestToUserConverter();
                    $converter->convertGuestToUser(
                        $guestSession,
                        $guestSession->email ?? $orders->first()->guest_email,
                        $guestSession->phone ?? $orders->first()->guest_phone,
                        $orders->first()->guest_name
                    );
                }
            }
        }
        
        return response()->json(['status' => 'success'], 200);
    }

    /**
     * Send order confirmation email to guest
     */
    protected function sendOrderConfirmationEmail(BuyerOrder $order): void
    {
        try {
            $trackingUrl = route('guest.orders.track', [
                'token' => $order->tracking_token,
                'email' => $order->guest_email
            ]);

            $message = "Dear {$order->guest_name},\n\n";
            $message .= "Thank you for your order!\n\n";
            $message .= "Order Number: {$order->order_number}\n";
            $message .= "Total Amount: " . number_format($order->total, 2) . "\n\n";
            $message .= "Track your order: {$trackingUrl}\n\n";
            $message .= "You can also track using:\n";
            $message .= "- Order Number: {$order->order_number}\n";
            $message .= "- Email: {$order->guest_email}\n\n";
            $message .= "Thank you for shopping with us!\n\n";
            $message .= "Best regards,\n";
            $message .= config('app.name');
            
            \Illuminate\Support\Facades\Mail::raw($message, function ($mail) use ($order) {
                $mail->to($order->guest_email)
                    ->subject("Order Confirmation - #{$order->order_number}");
            });
        } catch (\Exception $e) {
            Log::error('Failed to send guest order confirmation email', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Extract error message from Flutterwave response
     */
    private function extractFlutterwaveErrorMessage(?array $result = null, ?int $statusCode = null): string
    {
        if (!$result) {
            if ($statusCode === 403) {
                return 'Flutterwave API access denied. Please verify your API keys and account settings.';
            }
            if ($statusCode === 401) {
                return 'Flutterwave authentication failed. Please check your API keys.';
            }
            return 'Failed to initialize payment. Please try again.';
        }

        // Check for error message in various response structures
        if (isset($result['message'])) {
            return $result['message'];
        }

        if (isset($result['data']['message'])) {
            return $result['data']['message'];
        }

        if (isset($result['data']['processor_response'])) {
            return $result['data']['processor_response'];
        }

        if (isset($result['data']['note'])) {
            return $result['data']['note'];
        }

        if (isset($result['errors']) && is_array($result['errors'])) {
            $errorMessages = [];
            foreach ($result['errors'] as $error) {
                if (is_string($error)) {
                    $errorMessages[] = $error;
                } elseif (is_array($error) && isset($error[0])) {
                    $errorMessages[] = $error[0];
                }
            }
            if (!empty($errorMessages)) {
                return implode(', ', $errorMessages);
            }
        }

        // Default error message
        if ($statusCode === 403) {
            return 'Flutterwave API access denied. Please verify your API keys and account settings.';
        }
        if ($statusCode === 401) {
            return 'Flutterwave authentication failed. Please check your API keys.';
        }

        return 'Failed to initialize payment. Please try again.';
    }
}
