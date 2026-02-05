<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\AdminSetting;
use App\Models\SponsoredProduct;
use App\Models\SponsoredProductPendingPayment;
use App\Models\VendorProduct;
use App\Services\PaymentGatewayService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Stripe\Stripe;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;

class VendorSponsoredProductController extends Controller
{
    /**
     * List vendor's products (searchable) and sponsored products. Vendor can sponsor any product after paying.
     */
    public function index(Request $request): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        if (!$vendor) {
            return Inertia::render('vendor/sponsored-products/Index', [
                'pricingTiers' => [],
                'products' => ['data' => [], 'links' => []],
                'sponsoredProducts' => ['data' => []],
                'filters' => ['search' => ''],
            ]);
        }

        $pricing = AdminSetting::getValue('admin_settings_sponsored_product_pricing', ['tiers' => []]);
        $tiers = collect($pricing['tiers'] ?? [])->sortBy('days')->values()->all();

        $productsQuery = VendorProduct::where('vendor_id', $vendor->id)
            ->where('approval_status', 'approved')
            ->whereIn('status', ['active', 'published'])
            ->with('activeSponsored');

        if ($request->filled('search')) {
            $search = $request->search;
            $productsQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('sku', 'like', '%' . $search . '%');
            });
        }

        $products = $productsQuery->latest()
            ->paginate(12, ['*'], 'products_page')
            ->through(function ($product) {
                $image = $product->getFirstImageUrl();
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'price' => (float) $product->price,
                    'sale_price' => $product->sale_price ? (float) $product->sale_price : null,
                    'image' => $image ?? null,
                    'is_currently_sponsored' => $product->relationLoaded('activeSponsored') && $product->activeSponsored !== null,
                    'active_sponsored' => $product->relationLoaded('activeSponsored') && $product->activeSponsored
                        ? [
                            'id' => $product->activeSponsored->id,
                            'end_date' => $product->activeSponsored->end_date->format('Y-m-d'),
                            'days' => $product->activeSponsored->days,
                            'approval_status' => $product->activeSponsored->approval_status,
                        ]
                        : null,
                ];
            });

        $sponsoredProducts = SponsoredProduct::where('vendor_id', $vendor->id)
            ->with('product')
            ->latest()
            ->paginate(10)
            ->through(function ($sp) {
                $product = $sp->product;
                $image = $product ? $product->getFirstImageUrl() : null;
                return [
                    'id' => $sp->id,
                    'product_id' => $sp->product_id,
                    'product_name' => $product?->name ?? 'N/A',
                    'product_image' => $image ?? null,
                    'start_date' => $sp->start_date->format('Y-m-d'),
                    'end_date' => $sp->end_date->format('Y-m-d'),
                    'days' => $sp->days,
                    'amount_paid' => $sp->amount_paid ? (float) $sp->amount_paid : null,
                    'approval_status' => $sp->approval_status,
                    'is_active' => $sp->isActive(),
                ];
            });

        return Inertia::render('vendor/sponsored-products/Index', [
            'pricingTiers' => $tiers,
            'products' => $products,
            'sponsoredProducts' => $sponsoredProducts,
            'filters' => $request->only('search'),
            'payment_success' => $request->query('payment_success') === '1' || $request->query('payment_success') === 1,
            'just_sponsored_id' => $request->query('sponsored_id') ? (int) $request->query('sponsored_id') : null,
        ]);
    }

    /**
     * Initialize payment for sponsoring a product (Stripe, Flutterwave, or wallet).
     */
    public function pay(Request $request)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        if (!$vendor) {
            return back()->withErrors(['error' => 'Vendor profile not found.']);
        }

        $validated = $request->validate([
            'product_id' => 'required|exists:vendor_products,id',
            'days' => 'required|integer|min:7',
            'payment_method' => 'required|string|in:wallet,stripe,flutterwave',
        ]);

        $product = VendorProduct::where('id', $validated['product_id'])
            ->where('vendor_id', $vendor->id)
            ->where('approval_status', 'approved')
            ->whereIn('status', ['active', 'published'])
            ->first();

        if (!$product) {
            return back()->withErrors(['product_id' => 'Product not found or not eligible for sponsorship.']);
        }

        $pricing = AdminSetting::getValue('admin_settings_sponsored_product_pricing', ['tiers' => []]);
        $tiers = collect($pricing['tiers'] ?? [])->keyBy('days');
        $tier = $tiers->get((int) $validated['days']);
        if (!$tier) {
            return back()->withErrors(['days' => 'Selected duration is not available. Please choose from the pricing tiers.']);
        }

        $amount = (float) $tier['price'];
        if ($amount <= 0) {
            return back()->withErrors(['error' => 'Invalid price for selected duration.']);
        }

        // Block only if there is an approved, active sponsorship overlapping the new period
        $start = now();
        $end = now()->addDays((int) $validated['days']);
        $overlap = SponsoredProduct::where('product_id', $product->id)
            ->where('is_active', true)
            ->where(function ($q) {
                $q->where('approval_status', 'approved')->orWhereNull('approval_status');
            })
            ->where(function ($q) use ($start, $end) {
                $q->whereBetween('start_date', [$start, $end])
                    ->orWhereBetween('end_date', [$start, $end])
                    ->orWhere(function ($q2) use ($start, $end) {
                        $q2->where('start_date', '<=', $start)->where('end_date', '>=', $end);
                    });
            })
            ->exists();

        if ($overlap) {
            return back()->withErrors(['product_id' => 'This product already has an active approved sponsorship in this period.']);
        }

        if ($validated['payment_method'] === 'wallet') {
            return $this->processWalletPayment($vendor, $product, (int) $validated['days'], $amount);
        }

        $txRef = 'SP-' . $product->id . '-' . strtoupper(Str::random(10)) . '-' . time();
        $pending = SponsoredProductPendingPayment::create([
            'vendor_id' => $vendor->id,
            'product_id' => $product->id,
            'days' => (int) $validated['days'],
            'amount' => $amount,
            'transaction_id' => $txRef,
            'payment_method' => $validated['payment_method'],
        ]);

        if ($validated['payment_method'] === 'stripe') {
            return $this->initializeStripePayment($request, $pending, $user, $product);
        }

        return $this->initializeFlutterwavePayment($request, $pending, $user, $product);
    }

    private function processWalletPayment($vendor, VendorProduct $product, int $days, float $amount)
    {
        $currentBalance = (float) ($vendor->wallet_balance ?? 0);
        if ($currentBalance < $amount) {
            return back()->withErrors([
                'payment' => 'Insufficient wallet balance. You need ₦' . number_format($amount, 2) . '. Your balance: ₦' . number_format($currentBalance, 2),
            ]);
        }

        $startDate = Carbon::now();
        $endDate = $startDate->copy()->addDays($days);

        $vendor->update(['wallet_balance' => $currentBalance - $amount]);

        $sponsored = SponsoredProduct::create([
            'product_id' => $product->id,
            'vendor_id' => $vendor->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'days' => $days,
            'amount_paid' => $amount,
            'payment_reference' => 'WALLET-' . $product->id . '-' . time(),
            'position' => 1,
            'is_active' => true,
            'approval_status' => 'pending',
        ]);

        return redirect()->route('vendor.sponsored-products.index', [
            'payment_success' => 1,
            'sponsored_id' => $sponsored->id,
        ])->with('success', 'Payment successful! Your sponsorship is pending admin approval. Once approved, it will run until ' . $endDate->format('M j, Y') . '.');
    }

    private function initializeStripePayment(Request $request, SponsoredProductPendingPayment $pending, $user, VendorProduct $product)
    {
        $stripeSecretKey = PaymentGatewayService::getStripeSecretKey();
        $stripePublishableKey = PaymentGatewayService::getStripePublishableKey();

        if (empty($stripeSecretKey) || empty($stripePublishableKey)) {
            $pending->delete();
            return back()->withErrors([
                'payment' => 'Stripe is not configured. Please use Flutterwave or wallet.',
            ]);
        }

        Stripe::setApiKey($stripeSecretKey);
        $exchangeRate = PaymentGatewayService::getStripeExchangeRate();
        $totalInUSD = $pending->amount / $exchangeRate;
        $totalInCents = (int) round($totalInUSD * 100);

        if ($totalInCents < 50) {
            $pending->delete();
            return back()->withErrors(['payment' => 'Amount too small for Stripe (min $0.50 USD).']);
        }

        try {
            $session = Session::create([
                'payment_method_types' => ['card'],
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'usd',
                        'product_data' => [
                            'name' => 'Sponsored Product - ' . $product->name,
                            'description' => 'Sponsor this product for ' . $pending->days . ' days',
                        ],
                        'unit_amount' => $totalInCents,
                    ],
                    'quantity' => 1,
                ]],
                'mode' => 'payment',
                'success_url' => route('vendor.sponsored-products.payment.callback') . '?session_id={CHECKOUT_SESSION_ID}&method=stripe',
                'cancel_url' => route('vendor.sponsored-products.index'),
                'customer_email' => $user->email,
                'metadata' => [
                    'pending_id' => $pending->id,
                    'transaction_id' => $pending->transaction_id,
                    'type' => 'sponsored_product',
                ],
            ]);

            if ($session && $session->url) {
                return Inertia::render('vendor/payment/StripeRedirect', [
                    'redirectUrl' => $session->url,
                    'bannerId' => null,
                    'sponsoredProductPendingId' => $pending->id,
                ]);
            }
        } catch (ApiErrorException $e) {
            \Log::error('Stripe sponsored product payment error: ' . $e->getMessage());
            $pending->delete();
            return back()->withErrors(['payment' => 'Failed to initialize Stripe. Please try again.']);
        }

        $pending->delete();
        return back()->withErrors(['payment' => 'Failed to create payment session.']);
    }

    private function initializeFlutterwavePayment(Request $request, SponsoredProductPendingPayment $pending, $user, VendorProduct $product)
    {
        $secretKey = PaymentGatewayService::getFlutterwaveSecretKey();
        $publicKey = PaymentGatewayService::getFlutterwavePublicKey();

        if (empty($secretKey) || empty($publicKey)) {
            $pending->delete();
            return back()->withErrors(['payment' => 'Flutterwave is not configured.']);
        }

        $paymentData = [
            'tx_ref' => $pending->transaction_id,
            'amount' => round($pending->amount, 2),
            'currency' => 'NGN',
            'payment_options' => 'card,banktransfer,ussd',
            'redirect_url' => route('vendor.sponsored-products.payment.callback') . '?method=flutterwave',
            'customer' => [
                'email' => $user->email,
                'phonenumber' => $user->phone ?? '08000000000',
                'name' => $user->name ?? 'Vendor',
            ],
            'customizations' => [
                'title' => 'Sponsored Product',
                'description' => 'Sponsor: ' . $product->name . ' for ' . $pending->days . ' days',
                'logo' => asset('images/logo.png'),
            ],
            'meta' => [
                'pending_id' => $pending->id,
                'transaction_id' => $pending->transaction_id,
                'type' => 'sponsored_product',
            ],
        ];

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $secretKey,
                'Content-Type' => 'application/json',
            ])->post('https://api.flutterwave.com/v3/payments', $paymentData);

            $result = $response->json() ?? [];

            if ($response->successful() && isset($result['status']) && $result['status'] === 'success' && !empty($result['data']['link'])) {
                return Inertia::render('vendor/payment/Checkout', [
                    'paymentUrl' => $result['data']['link'],
                    'bannerId' => null,
                    'amount' => $pending->amount,
                    'sponsoredProductPendingId' => $pending->id,
                ]);
            }

            $pending->delete();
            return back()->withErrors(['payment' => $result['message'] ?? 'Failed to initialize payment.']);
        } catch (\Exception $e) {
            \Log::error('Flutterwave sponsored product error: ' . $e->getMessage());
            $pending->delete();
            return back()->withErrors(['payment' => 'Payment initialization failed.']);
        }
    }

    /**
     * Payment callback (Stripe or Flutterwave). Supports GET (redirect) and POST.
     */
    public function paymentCallback(Request $request)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        if (!$vendor) {
            return redirect()->route('vendor.sponsored-products.index')->withErrors(['payment' => 'Unauthorized.']);
        }

        $method = $request->query('method') ?? $request->input('method');

        if ($method === 'stripe') {
            return $this->handleStripeCallback($request, $vendor);
        }

        return $this->handleFlutterwaveCallback($request, $vendor);
    }

    private function handleStripeCallback(Request $request, $vendor)
    {
        $sessionId = $request->query('session_id');
        if (!$sessionId) {
            return redirect()->route('vendor.sponsored-products.index')->withErrors(['payment' => 'Invalid session.']);
        }

        try {
            Stripe::setApiKey(PaymentGatewayService::getStripeSecretKey());
            $session = Session::retrieve($sessionId);

            if ($session->payment_status !== 'paid') {
                return redirect()->route('vendor.sponsored-products.index')->withErrors(['payment' => 'Payment was not successful.']);
            }

            $meta = $session->metadata ?? null;
            $transactionId = null;
            if ($meta) {
                $transactionId = is_array($meta) ? ($meta['transaction_id'] ?? null) : ($meta->transaction_id ?? null);
            }
            if (!$transactionId) {
                return redirect()->route('vendor.sponsored-products.index')->withErrors(['payment' => 'Invalid payment metadata.']);
            }

            $pending = SponsoredProductPendingPayment::where('transaction_id', $transactionId)
                ->where('vendor_id', $vendor->id)
                ->first();

            if (!$pending) {
                return redirect()->route('vendor.sponsored-products.index')->withErrors(['payment' => 'Payment record not found.']);
            }

            return $this->completeSponsoredPayment($pending, $session->id);
        } catch (\Exception $e) {
            \Log::error('Stripe sponsored product callback: ' . $e->getMessage());
            return redirect()->route('vendor.sponsored-products.index')->withErrors(['payment' => 'Verification failed.']);
        }
    }

    private function handleFlutterwaveCallback(Request $request, $vendor)
    {
        $txRef = $request->query('tx_ref') ?? $request->input('tx_ref') ?? $request->query('transaction_id');
        if (!$txRef) {
            return redirect()->route('vendor.sponsored-products.index')->withErrors(['payment' => 'Invalid reference.']);
        }

        $pending = SponsoredProductPendingPayment::where('transaction_id', $txRef)->where('vendor_id', $vendor->id)->first();
        if (!$pending) {
            return redirect()->route('vendor.sponsored-products.index')->withErrors(['payment' => 'Payment record not found.']);
        }

        try {
            $secretKey = PaymentGatewayService::getFlutterwaveSecretKey();
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $secretKey,
                'Content-Type' => 'application/json',
            ])->get('https://api.flutterwave.com/v3/transactions/verify-by-reference?tx_ref=' . urlencode($txRef));

            $result = $response->json() ?? [];

            if (!$response->successful() || ($result['data']['status'] ?? '') !== 'successful') {
                return redirect()->route('vendor.sponsored-products.index')->withErrors(['payment' => 'Payment verification failed.']);
            }

            $amountPaid = (float) ($result['data']['amount'] ?? 0);
            if (abs($amountPaid - (float) $pending->amount) > 0.02) {
                return redirect()->route('vendor.sponsored-products.index')->withErrors(['payment' => 'Amount mismatch.']);
            }

            $ref = $result['data']['tx_ref'] ?? $txRef;
            return $this->completeSponsoredPayment($pending, $ref);
        } catch (\Exception $e) {
            \Log::error('Flutterwave sponsored product callback: ' . $e->getMessage());
            return redirect()->route('vendor.sponsored-products.index')->withErrors(['payment' => 'Verification failed.']);
        }
    }

    private function completeSponsoredPayment(SponsoredProductPendingPayment $pending, string $paymentReference)
    {
        $startDate = Carbon::now();
        $endDate = $startDate->copy()->addDays($pending->days);

        SponsoredProduct::create([
            'product_id' => $pending->product_id,
            'vendor_id' => $pending->vendor_id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'days' => $pending->days,
            'amount_paid' => $pending->amount,
            'payment_reference' => $paymentReference,
            'position' => 1,
            'is_active' => true,
            'approval_status' => 'pending',
        ]);

        $pending->delete();

        return redirect()->route('vendor.sponsored-products.index', [
            'payment_success' => 1,
            'sponsored_id' => $sponsored->id,
        ])->with('success', 'Payment successful! Your sponsorship is pending admin approval. Once approved, it will run until ' . $endDate->format('M j, Y') . '.');
    }
}
