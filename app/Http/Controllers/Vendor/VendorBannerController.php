<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\BannerSlot;
use App\Models\BannerSlotPricing;
use App\Models\VendorBanner;
use App\Models\VendorProduct;
use App\Services\PaymentGatewayService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Stripe\Stripe;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;

class VendorBannerController extends Controller
{
    public function index(): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        if (!$vendor) {
            $vendor = \App\Models\Vendor::create([
                'user_id' => $user->id,
                'store_name' => $user->store_name ?? 'My Store',
                'store_description' => $user->store_description ?? null,
                'status' => 'active',
                'is_verified' => false,
                'wallet_balance' => 0,
            ]);
        }

        try {
            $slots = BannerSlot::with(['pricings' => function ($query) {
                $query->where('is_active', true)->orderBy('display_order')->orderBy('duration_days');
            }])->where('is_active', true)->orderBy('display_order')->get();
        } catch (\Exception $e) {
            // Handle case where tables don't exist
            if (!\Illuminate\Support\Facades\Schema::hasTable('banner_slots')) {
                return Inertia::render('vendor/banner-promotions/Index', [
                    'slots' => [],
                    'banners' => ['data' => []],
                    'activeSlotBanners' => [],
                    'products' => [],
                    'error' => 'Banner slots table is missing. Please run: php artisan migrate',
                ]);
            }
            throw $e;
        }

        $banners = VendorBanner::with(['bannerSlot', 'product'])
            ->where('vendor_id', $vendor->id)
            ->latest()
            ->paginate(10);

        $activeSlotBanners = VendorBanner::with('bannerSlot')
            ->active()
            ->get()
            ->groupBy(fn ($banner) => $banner->bannerSlot->code ?? 'UNKNOWN');

        $products = VendorProduct::where('vendor_id', $vendor->id)
            ->select('id', 'name', 'slug')
            ->orderBy('name')
            ->get();

        return Inertia::render('vendor/banner-promotions/Index', [
            'slots' => $slots,
            'banners' => $banners,
            'activeSlotBanners' => $activeSlotBanners,
            'products' => $products,
            'wallet_balance' => (float) ($vendor->wallet_balance ?? 0),
        ]);
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        if (!$vendor) {
            $vendor = \App\Models\Vendor::create([
                'user_id' => $user->id,
                'store_name' => $user->store_name ?? 'My Store',
                'store_description' => $user->store_description ?? null,
                'status' => 'active',
                'is_verified' => false,
                'wallet_balance' => 0,
            ]);
        }

        $validated = $request->validate([
            'banner_slot_id' => 'required|exists:banner_slots,id',
            'pricing_id' => 'required|exists:banner_slot_pricings,id',
            'product_id' => 'nullable|exists:vendor_products,id',
            'title' => 'nullable|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'discount' => 'nullable|string|max:255',
            'brand' => 'nullable|string|max:255',
            'button_text' => 'nullable|string|max:100',
            'button_link' => 'nullable|string|max:500',
            'desktop_image' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
            'mobile_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'payment_method' => 'required|string|in:wallet,stripe,flutterwave',
        ]);

        $slot = BannerSlot::findOrFail($validated['banner_slot_id']);
        $pricing = BannerSlotPricing::where('banner_slot_id', $slot->id)
            ->where('is_active', true)
            ->findOrFail($validated['pricing_id']);

        $product = null;
        if (!empty($validated['product_id'])) {
            $product = VendorProduct::where('id', $validated['product_id'])
                ->where('vendor_id', $vendor->id)
                ->first();
            if (!$product) {
                return back()->withErrors(['product_id' => 'Selected product is not available for this vendor.']);
            }
        }

        // Validate mobile image requirement for main slider
        if ($slot->code === 'HERO_MAIN_SLIDER' && !$request->hasFile('mobile_image')) {
            // Delete uploaded desktop image to clean up
            if (isset($desktopPath)) {
                Storage::disk('public')->delete($desktopPath);
            }
            return back()->withErrors([
                'mobile_image' => 'Mobile banner image is required for the Main Hero Slider. Please upload both desktop and mobile versions.',
            ]);
        }

        $desktopImage = $request->file('desktop_image');
        $mobileImage = $request->file('mobile_image');

        $this->validateImageDimensions($desktopImage, [
            $slot->desktop_width_min,
            $slot->desktop_width_max,
            $slot->desktop_height_min,
            $slot->desktop_height_max,
        ], 'desktop_image');

        if ($mobileImage) {
            $this->validateImageDimensions($mobileImage, [
                $slot->mobile_width_min,
                $slot->mobile_width_max,
                $slot->mobile_height_min,
                $slot->mobile_height_max,
            ], 'mobile_image');
        }

        $desktopPath = $desktopImage->store('vendor-banners', 'public');
        $mobilePath = $mobileImage ? $mobileImage->store('vendor-banners', 'public') : null;

        $startsAt = Carbon::now();
        $endsAt = $startsAt->copy()->addDays((int) $pricing->duration_days);

        $buttonLink = $validated['button_link'] ?? null;
        if (!$buttonLink && $product) {
            $buttonLink = '/products/' . $product->slug;
        }

        // Create banner first with pending payment status
        $banner = VendorBanner::create([
            'vendor_id' => $vendor->id,
            'banner_slot_id' => $slot->id,
            'product_id' => $product?->id,
            'title' => $validated['title'] ?? null,
            'subtitle' => $validated['subtitle'] ?? null,
            'discount' => $validated['discount'] ?? null,
            'brand' => $validated['brand'] ?? null,
            'button_text' => $validated['button_text'] ?? null,
            'button_link' => $buttonLink,
            'desktop_image' => $desktopPath,
            'mobile_image' => $mobilePath,
            'duration_days' => $pricing->duration_days,
            'price' => $pricing->price,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => 'pending',
            'payment_status' => 'pending',
            'payment_method' => $validated['payment_method'],
        ]);

        // Initialize payment based on selected method
        $paymentMethod = $validated['payment_method'];
        
        if ($paymentMethod === 'wallet') {
            return $this->processWalletPayment($banner, $pricing, $vendor);
        } elseif ($paymentMethod === 'stripe') {
            return $this->initializeStripePayment($request, $banner, $pricing, $user);
        } else {
            return $this->initializeFlutterwavePayment($request, $banner, $pricing, $user);
        }
    }

    public function update(Request $request, VendorBanner $banner)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        if (!$vendor || $banner->vendor_id !== $vendor->id) {
            abort(403);
        }

        // Only allow editing rejected banners
        if ($banner->status !== 'rejected') {
            return back()->withErrors(['error' => 'You can only edit rejected banners.']);
        }

        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'discount' => 'nullable|string|max:255',
            'brand' => 'nullable|string|max:255',
            'button_text' => 'nullable|string|max:100',
            'button_link' => 'nullable|string|max:500',
            'desktop_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'mobile_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $updateData = [];

        // Update text fields
        if (isset($validated['title'])) $updateData['title'] = $validated['title'];
        if (isset($validated['subtitle'])) $updateData['subtitle'] = $validated['subtitle'];
        if (isset($validated['discount'])) $updateData['discount'] = $validated['discount'];
        if (isset($validated['brand'])) $updateData['brand'] = $validated['brand'];
        if (isset($validated['button_text'])) $updateData['button_text'] = $validated['button_text'];
        if (isset($validated['button_link'])) $updateData['button_link'] = $validated['button_link'];

        // Handle image uploads
        if ($request->hasFile('desktop_image')) {
            // Delete old image
            if ($banner->desktop_image) {
                Storage::disk('public')->delete($banner->desktop_image);
            }
            $updateData['desktop_image'] = $request->file('desktop_image')->store('vendor-banners', 'public');
        }

        if ($request->hasFile('mobile_image')) {
            // Delete old image
            if ($banner->mobile_image) {
                Storage::disk('public')->delete($banner->mobile_image);
            }
            $updateData['mobile_image'] = $request->file('mobile_image')->store('vendor-banners', 'public');
        }

        $banner->update($updateData);

        return back()->with('success', 'Banner updated successfully. You can now resubmit it.');
    }

    public function resubmit(Request $request, VendorBanner $banner)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        if (!$vendor || $banner->vendor_id !== $vendor->id) {
            abort(403);
        }

        // Only allow resubmitting rejected banners
        if ($banner->status !== 'rejected') {
            return back()->withErrors(['error' => 'You can only resubmit rejected banners.']);
        }

        $validated = $request->validate([
            'payment_method' => 'required|string|in:wallet,stripe,flutterwave',
        ]);

        $paymentMethod = $validated['payment_method'];
        $pricing = BannerSlotPricing::find($banner->banner_slot_id);

        // Reset banner status and payment status
        $banner->update([
            'status' => 'pending',
            'payment_status' => 'pending',
            'payment_method' => $paymentMethod,
            'admin_note' => null, // Clear previous admin note
        ]);

        // Process payment
        if ($paymentMethod === 'wallet') {
            return $this->processWalletPayment($banner, $banner->bannerSlot->pricings()->where('duration_days', $banner->duration_days)->first() ?? $banner->bannerSlot->pricings()->first(), $vendor);
        } elseif ($paymentMethod === 'stripe') {
            return $this->initializeStripePayment($request, $banner, $banner->bannerSlot->pricings()->where('duration_days', $banner->duration_days)->first() ?? $banner->bannerSlot->pricings()->first(), $user);
        } else {
            return $this->initializeFlutterwavePayment($request, $banner, $banner->bannerSlot->pricings()->where('duration_days', $banner->duration_days)->first() ?? $banner->bannerSlot->pricings()->first(), $user);
        }
    }

    private function processWalletPayment(VendorBanner $banner, $pricing, $vendor)
    {
        $requiredAmount = $pricing->price ?? $banner->price;
        $currentBalance = (float) ($vendor->wallet_balance ?? 0);

        if ($currentBalance < $requiredAmount) {
            // Insufficient balance - redirect to payment gateway selection
            return back()->withErrors([
                'payment' => 'Insufficient wallet balance. Your balance is ₦' . number_format($currentBalance, 2) . ' but you need ₦' . number_format($requiredAmount, 2) . '. Please use Stripe or Flutterwave payment method.'
            ]);
        }

        // Deduct from wallet
        $newBalance = $currentBalance - $requiredAmount;
        $vendor->update([
            'wallet_balance' => $newBalance,
        ]);

        // Update banner payment status
        $banner->update([
            'payment_status' => 'paid',
            'transaction_id' => 'WALLET-' . $banner->id . '-' . time(),
        ]);

        \Log::info('Banner payment processed from vendor wallet', [
            'banner_id' => $banner->id,
            'vendor_id' => $vendor->id,
            'amount' => $requiredAmount,
            'previous_balance' => $currentBalance,
            'new_balance' => $newBalance,
        ]);

        return redirect()->route('vendor.banner-promotions.index')
            ->with('success', 'Payment successful! Your banner submission is now pending admin approval.');
    }

    private function initializeStripePayment(Request $request, VendorBanner $banner, BannerSlotPricing $pricing, $user)
    {
        $stripeSecretKey = PaymentGatewayService::getStripeSecretKey();
        $stripePublishableKey = PaymentGatewayService::getStripePublishableKey();
        
        if (empty($stripeSecretKey) || empty($stripePublishableKey)) {
            // Clean up banner if payment initialization fails
            Storage::disk('public')->delete($banner->desktop_image);
            if ($banner->mobile_image) {
                Storage::disk('public')->delete($banner->mobile_image);
            }
            $banner->delete();
            
            return back()->withErrors([
                'payment' => 'Stripe payment is not configured. Please configure Stripe keys in Admin Settings > Payment Settings or use Flutterwave payment method.'
            ]);
        }
        
        Stripe::setApiKey($stripeSecretKey);
        
        $txRef = 'STRIPE-BANNER-' . $banner->id . '-' . strtoupper(Str::random(12)) . '-' . time();
        
        // Convert NGN to USD for Stripe payment
        $exchangeRate = PaymentGatewayService::getStripeExchangeRate();
        $totalInUSD = $pricing->price / $exchangeRate;
        $totalInCents = round($totalInUSD * 100);
        
        if ($totalInCents < 50) {
            Storage::disk('public')->delete($banner->desktop_image);
            if ($banner->mobile_image) {
                Storage::disk('public')->delete($banner->mobile_image);
            }
            $banner->delete();
            
            return back()->withErrors([
                'payment' => 'Payment amount is too small. Minimum charge is $0.50 USD.'
            ]);
        }
        
        try {
            $session = Session::create([
                'payment_method_types' => ['card'],
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'usd',
                        'product_data' => [
                            'name' => 'Banner Promotion - ' . $banner->bannerSlot->name,
                            'description' => 'Banner promotion for ' . $pricing->duration_days . ' days',
                        ],
                        'unit_amount' => $totalInCents,
                    ],
                    'quantity' => 1,
                ]],
                'mode' => 'payment',
                'success_url' => route('vendor.banner.payment.callback', ['banner' => $banner->id]) . '?session_id={CHECKOUT_SESSION_ID}&method=stripe',
                'cancel_url' => route('vendor.banner-promotions.index'),
                'customer_email' => $user->email,
                'metadata' => [
                    'banner_id' => $banner->id,
                    'vendor_id' => $banner->vendor_id,
                    'transaction_ref' => $txRef,
                    'type' => 'banner_promotion',
                ],
            ]);

            if ($session && $session->url) {
                $banner->update(['transaction_id' => $txRef]);
                
                return Inertia::render('vendor/payment/StripeRedirect', [
                    'redirectUrl' => $session->url,
                    'bannerId' => $banner->id,
                ]);
            }
            
            throw new \Exception('Failed to create Stripe checkout session.');
        } catch (ApiErrorException $e) {
            \Log::error('Stripe banner payment initialization error: ' . $e->getMessage());
            Storage::disk('public')->delete($banner->desktop_image);
            if ($banner->mobile_image) {
                Storage::disk('public')->delete($banner->mobile_image);
            }
            $banner->delete();
            
            return back()->withErrors(['payment' => 'Payment initialization failed: ' . $e->getMessage()]);
        } catch (\Exception $e) {
            \Log::error('Stripe banner payment initialization error: ' . $e->getMessage());
            Storage::disk('public')->delete($banner->desktop_image);
            if ($banner->mobile_image) {
                Storage::disk('public')->delete($banner->mobile_image);
            }
            $banner->delete();
            
            return back()->withErrors(['payment' => 'Payment initialization failed. Please try again.']);
        }
    }

    private function initializeFlutterwavePayment(Request $request, VendorBanner $banner, BannerSlotPricing $pricing, $user)
    {
        $secretKey = PaymentGatewayService::getFlutterwaveSecretKey();
        $publicKey = PaymentGatewayService::getFlutterwavePublicKey();

        if (empty($secretKey) || empty($publicKey)) {
            // Clean up banner if payment initialization fails
            Storage::disk('public')->delete($banner->desktop_image);
            if ($banner->mobile_image) {
                Storage::disk('public')->delete($banner->mobile_image);
            }
            $banner->delete();
            
            return back()->withErrors([
                'payment' => 'Flutterwave payment is not configured. Please contact support or use Stripe payment method.'
            ]);
        }

        $txRef = 'FLW-BANNER-' . $banner->id . '-' . strtoupper(Str::random(12)) . '-' . time();
        
        $paymentData = [
            'tx_ref' => $txRef,
            'amount' => round($pricing->price, 2),
            'currency' => 'NGN',
            'payment_options' => 'card,banktransfer,ussd',
            'redirect_url' => route('vendor.banner.payment.callback', ['banner' => $banner->id]) . '?method=flutterwave',
            'customer' => [
                'email' => $user->email,
                'phonenumber' => $user->phone ?? '08000000000',
                'name' => $user->name ?? 'Vendor',
            ],
            'customizations' => [
                'title' => 'Banner Promotion Payment',
                'description' => 'Banner promotion for ' . $banner->bannerSlot->name . ' - ' . $pricing->duration_days . ' days',
                'logo' => asset('images/logo.png'),
            ],
            'meta' => [
                'banner_id' => $banner->id,
                'vendor_id' => $banner->vendor_id,
                'type' => 'banner_promotion',
            ],
        ];

        try {
            $banner->update(['transaction_id' => $txRef]);
            
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $secretKey,
                'Content-Type' => 'application/json',
            ])->post('https://api.flutterwave.com/v3/payments', $paymentData);

            $statusCode = $response->status();
            $result = $response->json() ?? [];

            if ($statusCode >= 200 && $statusCode < 300) {
                if (isset($result['status']) && $result['status'] === 'success') {
                    if (isset($result['data']['link']) && !empty($result['data']['link'])) {
                        return Inertia::render('vendor/payment/Checkout', [
                            'paymentUrl' => $result['data']['link'],
                            'bannerId' => $banner->id,
                            'amount' => $pricing->price,
                        ]);
                    } else {
                        Storage::disk('public')->delete($banner->desktop_image);
                        if ($banner->mobile_image) {
                            Storage::disk('public')->delete($banner->mobile_image);
                        }
                        $banner->delete();
                        
                        return back()->withErrors(['payment' => 'Payment link not received from Flutterwave. Please try again.']);
                    }
                } else {
                    $errorMsg = $result['message'] ?? 'Failed to initialize payment. Please try again.';
                    Storage::disk('public')->delete($banner->desktop_image);
                    if ($banner->mobile_image) {
                        Storage::disk('public')->delete($banner->mobile_image);
                    }
                    $banner->delete();
                    
                    return back()->withErrors(['payment' => $errorMsg]);
                }
            } else {
                $errorMsg = $result['message'] ?? 'Payment initialization failed. Please try again.';
                Storage::disk('public')->delete($banner->desktop_image);
                if ($banner->mobile_image) {
                    Storage::disk('public')->delete($banner->mobile_image);
                }
                $banner->delete();
                
                return back()->withErrors(['payment' => $errorMsg]);
            }
        } catch (\Exception $e) {
            \Log::error('Flutterwave banner payment initialization error: ' . $e->getMessage());
            Storage::disk('public')->delete($banner->desktop_image);
            if ($banner->mobile_image) {
                Storage::disk('public')->delete($banner->mobile_image);
            }
            $banner->delete();
            
            return back()->withErrors(['payment' => 'Payment initialization failed: ' . $e->getMessage()]);
        }
    }

    public function destroy(VendorBanner $banner)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        if (!$vendor || $banner->vendor_id !== $vendor->id) {
            abort(403);
        }

        // Refund payment to vendor wallet if payment was made and not already refunded
        $paymentStatus = strtolower(trim($banner->payment_status ?? ''));
        $wasPaid = ($paymentStatus === 'paid');
        $shouldRefund = $wasPaid && $banner->price > 0;
        
        if ($shouldRefund) {
            $currentBalance = (float) ($vendor->wallet_balance ?? 0);
            $refundAmount = $banner->price;
            $newBalance = $currentBalance + $refundAmount;
            
            $vendor->update([
                'wallet_balance' => $newBalance,
            ]);

            \Log::info('Banner payment refunded to vendor wallet (deleted by vendor)', [
                'banner_id' => $banner->id,
                'vendor_id' => $vendor->id,
                'refund_amount' => $refundAmount,
                'transaction_id' => $banner->transaction_id,
                'previous_balance' => $currentBalance,
                'new_balance' => $newBalance,
            ]);
        }

        // Delete images
        if ($banner->desktop_image) {
            Storage::disk('public')->delete($banner->desktop_image);
        }
        if ($banner->mobile_image) {
            Storage::disk('public')->delete($banner->mobile_image);
        }

        $banner->delete();

        $refundMessage = $shouldRefund ? ' Payment has been refunded to your wallet.' : '';
        return back()->with('success', 'Banner deleted.' . $refundMessage);
    }

    public function paymentCallback(Request $request, VendorBanner $banner)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor || $banner->vendor_id !== $vendor->id) {
            abort(403, 'Unauthorized access to banner payment callback.');
        }

        $method = $request->query('method') ?? $request->input('method');

        if ($method === 'stripe') {
            return $this->handleStripeCallback($request, $banner);
        } else {
            return $this->handleFlutterwaveCallback($request, $banner);
        }
    }

    private function handleStripeCallback(Request $request, VendorBanner $banner)
    {
        $sessionId = $request->query('session_id');
        
        if (!$sessionId) {
            return redirect()->route('vendor.banner-promotions.index')
                ->withErrors(['payment' => 'Invalid payment session.']);
        }

        try {
            Stripe::setApiKey(PaymentGatewayService::getStripeSecretKey());
            $session = Session::retrieve($sessionId);

            if ($session->payment_status === 'paid') {
                $banner->update([
                    'payment_status' => 'paid',
                    'transaction_id' => $session->id,
                ]);

                return redirect()->route('vendor.banner-promotions.index')
                    ->with('success', 'Payment successful! Your banner submission is now pending admin approval.');
            } else {
                // Payment not successful - delete banner and images
                Storage::disk('public')->delete($banner->desktop_image);
                if ($banner->mobile_image) {
                    Storage::disk('public')->delete($banner->mobile_image);
                }
                $banner->delete();

                return redirect()->route('vendor.banner-promotions.index')
                    ->withErrors(['payment' => 'Payment was not successful. Please try again.']);
            }
        } catch (\Exception $e) {
            \Log::error('Stripe banner payment callback error: ' . $e->getMessage());
            
            // Clean up on error
            Storage::disk('public')->delete($banner->desktop_image);
            if ($banner->mobile_image) {
                Storage::disk('public')->delete($banner->mobile_image);
            }
            $banner->delete();

            return redirect()->route('vendor.banner-promotions.index')
                ->withErrors(['payment' => 'Payment verification failed. Please contact support if payment was deducted.']);
        }
    }

    private function handleFlutterwaveCallback(Request $request, VendorBanner $banner)
    {
        $txRef = $request->query('tx_ref') ?? $banner->transaction_id;
        $transactionId = $request->query('transaction_id');
        $status = $request->query('status');

        if (!$txRef) {
            // Clean up on error
            Storage::disk('public')->delete($banner->desktop_image);
            if ($banner->mobile_image) {
                Storage::disk('public')->delete($banner->mobile_image);
            }
            $banner->delete();
            
            return redirect()->route('vendor.banner-promotions.index')
                ->withErrors(['payment' => 'Invalid payment reference.']);
        }

        try {
            $secretKey = PaymentGatewayService::getFlutterwaveSecretKey();
            
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $secretKey,
                'Content-Type' => 'application/json',
            ])->get("https://api.flutterwave.com/v3/transactions/verify-by-reference?tx_ref={$txRef}");

            $result = $response->json();
            
            if ($response->successful() && 
                isset($result['status']) && 
                $result['status'] === 'success' && 
                isset($result['data']['status']) && 
                $result['data']['status'] === 'successful') {
                
                // Verify amount matches
                $amountPaid = $result['data']['amount'] ?? 0;
                if (abs($amountPaid - $banner->price) < 0.01) {
                    $banner->update([
                        'payment_status' => 'paid',
                        'transaction_id' => $result['data']['tx_ref'] ?? $txRef,
                    ]);

                    return redirect()->route('vendor.banner-promotions.index')
                        ->with('success', 'Payment successful! Your banner submission is now pending admin approval.');
                } else {
                    // Amount mismatch - clean up
                    Storage::disk('public')->delete($banner->desktop_image);
                    if ($banner->mobile_image) {
                        Storage::disk('public')->delete($banner->mobile_image);
                    }
                    $banner->delete();

                    return redirect()->route('vendor.banner-promotions.index')
                        ->withErrors(['payment' => 'Payment amount mismatch. Please contact support.']);
                }
            } else {
                // Payment not successful - clean up
                Storage::disk('public')->delete($banner->desktop_image);
                if ($banner->mobile_image) {
                    Storage::disk('public')->delete($banner->mobile_image);
                }
                $banner->delete();

                return redirect()->route('vendor.banner-promotions.index')
                    ->withErrors(['payment' => 'Payment verification failed. Please try again.']);
            }
        } catch (\Exception $e) {
            \Log::error('Flutterwave banner payment callback error: ' . $e->getMessage());
            
            // Clean up on error
            Storage::disk('public')->delete($banner->desktop_image);
            if ($banner->mobile_image) {
                Storage::disk('public')->delete($banner->mobile_image);
            }
            $banner->delete();

            return redirect()->route('vendor.banner-promotions.index')
                ->withErrors(['payment' => 'Payment verification failed. Please contact support if payment was deducted.']);
        }
    }

    private function validateImageDimensions($image, array $bounds, string $field)
    {
        [$minWidth, $maxWidth, $minHeight, $maxHeight] = $bounds;
        if (!$minWidth || !$maxWidth || !$minHeight || !$maxHeight) {
            return;
        }

        $imageInfo = getimagesize($image->getPathname());
        $width = $imageInfo[0] ?? 0;
        $height = $imageInfo[1] ?? 0;

        if ($width < $minWidth || $width > $maxWidth || $height < $minHeight || $height > $maxHeight) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $field => "Image dimensions must be between {$minWidth}x{$minHeight}px and {$maxWidth}x{$maxHeight}px. Your image is {$width}x{$height}px.",
            ]);
        }
    }
}

