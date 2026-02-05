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

        // Get current homepage hero slides and side banners (same logic as HomeController)
        $currentHeroSlides = collect([]);
        $currentHeroSideBanners = collect([]);
        
        try {
            $slotCodes = \App\Models\BannerSlot::where('is_active', true)->pluck('id', 'code');
            $mainSlotId = $slotCodes['HERO_MAIN_SLIDER'] ?? null;
            $sideTopSlotId = $slotCodes['HERO_SIDE_TOP'] ?? null;
            $sideBottomSlotId = $slotCodes['HERO_SIDE_BOTTOM'] ?? null;

            if ($mainSlotId) {
                $currentHeroSlides = VendorBanner::with('bannerSlot')
                    ->active()
                    ->where('banner_slot_id', $mainSlotId)
                    ->orderByRaw('CASE WHEN starts_at IS NOT NULL THEN starts_at ELSE created_at END DESC')
                    ->orderBy('created_at', 'desc')
                    ->get()
                    ->map(function ($banner) {
                        return [
                            'id' => $banner->id,
                            'desktop_image' => $banner->desktop_image,
                            'mobile_image' => $banner->mobile_image,
                            'title' => $banner->title,
                            'subtitle' => $banner->subtitle,
                            'discount' => $banner->discount,
                            'button_text' => $banner->button_text,
                            'button_link' => $banner->button_link,
                            'vendor_id' => $banner->vendor_id,
                        ];
                    });
            }

            $sideTopBanner = $sideTopSlotId
                ? VendorBanner::active()
                    ->where('banner_slot_id', $sideTopSlotId)
                    ->orderByRaw('CASE WHEN starts_at IS NOT NULL THEN starts_at ELSE created_at END DESC')
                    ->orderBy('created_at', 'desc')
                    ->first()
                : null;
            $sideBottomBanner = $sideBottomSlotId
                ? VendorBanner::active()
                    ->where('banner_slot_id', $sideBottomSlotId)
                    ->orderByRaw('CASE WHEN starts_at IS NOT NULL THEN starts_at ELSE created_at END DESC')
                    ->orderBy('created_at', 'desc')
                    ->first()
                : null;

            $currentHeroSideBanners = collect([$sideTopBanner, $sideBottomBanner])
                ->filter()
                ->map(function ($banner) {
                    return [
                        'id' => $banner->id,
                        'desktop_image' => $banner->desktop_image,
                        'title' => $banner->title,
                        'subtitle' => $banner->subtitle,
                        'button_text' => $banner->button_text,
                        'button_link' => $banner->button_link,
                        'slot_code' => $banner->bannerSlot->code ?? null,
                        'vendor_id' => $banner->vendor_id,
                    ];
                });
        } catch (\Exception $e) {
            // Skip if there's an error
        }

        $products = VendorProduct::where('vendor_id', $vendor->id)
            ->select('id', 'name', 'slug')
            ->orderBy('name')
            ->get();

        return Inertia::render('vendor/banner-promotions/Index', [
            'slots' => $slots,
            'banners' => $banners,
            'activeSlotBanners' => $activeSlotBanners,
            'currentHeroSlides' => $currentHeroSlides,
            'currentHeroSideBanners' => $currentHeroSideBanners,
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
            'payment_method' => 'nullable|string|in:wallet,stripe,flutterwave',
            'pay_later' => 'nullable|boolean',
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
            $mobileBounds = ($slot->code ?? '') === 'HERO_MAIN_SLIDER'
                ? [380, 380, 550, 550]
                : [$slot->mobile_width_min, $slot->mobile_width_max, $slot->mobile_height_min, $slot->mobile_height_max];
            $this->validateImageDimensions($mobileImage, $mobileBounds, 'mobile_image');
        }

        $desktopPath = $desktopImage->store('vendor-banners', 'public');
        $mobilePath = $mobileImage ? $mobileImage->store('vendor-banners', 'public') : null;

        $startsAt = Carbon::now();
        $endsAt = $startsAt->copy()->addDays((int) $pricing->duration_days);

        $buttonLink = $validated['button_link'] ?? null;
        if (!$buttonLink && $product) {
            $buttonLink = '/products/' . $product->slug;
        }

        // Check if vendor has customizer config and link it to this banner
        $vendorSettings = $vendor->settings ?? [];
        $customizerConfig = $vendorSettings['hero_banner_config'] ?? null;
        $bannerSettings = [];
        if ($customizerConfig && is_array($customizerConfig)) {
            $bannerSettings['hero_banner_config'] = $customizerConfig;
        }

        $payLater = !empty($validated['pay_later']) || empty($validated['payment_method']);
        $paymentMethod = $validated['payment_method'] ?? null;

        // Create banner; unpaid if pay_later or no payment_method (shows in Your Banner Submissions until vendor pays)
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
            'payment_status' => $payLater ? 'unpaid' : 'pending',
            'payment_method' => $paymentMethod ?? 'wallet',
            'settings' => $bannerSettings,
        ]);

        if ($payLater) {
            return redirect()->route('vendor.banner-promotions.index')
                ->with('success', 'Banner added to your submissions. Pay the slot amount to send it for admin approval.');
        }

        // Initialize payment based on selected method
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

    /**
     * Pay for an unpaid banner submission. Vendor picks duration (admin-set pricings); price auto-applies. After payment, admin can approve/reject.
     */
    public function pay(Request $request, VendorBanner $banner)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        if (!$vendor || $banner->vendor_id !== $vendor->id) {
            abort(403);
        }
        if ($banner->payment_status !== 'unpaid') {
            return back()->withErrors(['error' => 'This banner has already been paid or is not eligible for payment.']);
        }

        $validated = $request->validate([
            'payment_method' => 'required|string|in:wallet,stripe,flutterwave',
            'pricing_id' => 'nullable|exists:banner_slot_pricings,id',
        ]);

        $pricing = null;
        if (!empty($validated['pricing_id'])) {
            $pricing = BannerSlotPricing::where('id', $validated['pricing_id'])
                ->where('banner_slot_id', $banner->banner_slot_id)
                ->where('is_active', true)
                ->first();
        }
        if (!$pricing) {
            $pricing = BannerSlotPricing::where('banner_slot_id', $banner->banner_slot_id)
                ->where('duration_days', $banner->duration_days)
                ->where('is_active', true)
                ->first();
        }
        if (!$pricing) {
            $pricing = $banner->bannerSlot->pricings()->where('is_active', true)->orderBy('duration_days')->first();
        }
        if (!$pricing) {
            return back()->withErrors(['error' => 'No pricing found for this slot. Please contact support.']);
        }

        // Update banner with chosen duration and price (admin sees these after payment)
        // Do not set starts_at/ends_at here for Stripe/Flutterwave – set on successful callback so we don't leave dates set if payment fails
        $banner->update([
            'payment_method' => $validated['payment_method'],
            'duration_days' => $pricing->duration_days,
            'price' => $pricing->price,
        ]);

        $paymentMethod = $validated['payment_method'];
        if ($paymentMethod === 'wallet') {
            return $this->processWalletPayment($banner, $pricing, $vendor);
        } elseif ($paymentMethod === 'stripe') {
            return $this->initializeStripePayment($request, $banner, $pricing, $user);
        } else {
            return $this->initializeFlutterwavePayment($request, $banner, $pricing, $user);
        }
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
        $pricing = BannerSlotPricing::where('banner_slot_id', $banner->banner_slot_id)
            ->where('duration_days', $banner->duration_days)
            ->where('is_active', true)
            ->first();
        if (!$pricing) {
            $pricing = $banner->bannerSlot->pricings()->where('is_active', true)->orderBy('duration_days')->first();
        }
        if (!$pricing) {
            return back()->withErrors(['error' => 'No pricing found for this slot.']);
        }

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
        $requiredAmount = (float) ($pricing->price ?? $banner->price ?? 0);
        $currentBalance = (float) ($vendor->wallet_balance ?? 0);

        if ($currentBalance < $requiredAmount) {
            return back()->withErrors([
                'payment' => 'Insufficient wallet balance. Your balance is ₦' . number_format($currentBalance, 2) . ' but you need ₦' . number_format($requiredAmount, 2) . '. Please use Stripe or Flutterwave payment method.'
            ]);
        }

        $durationDays = (int) ($pricing->duration_days ?? $banner->duration_days ?? 30);
        $startsAt = Carbon::now();
        $endsAt = $startsAt->copy()->addDays($durationDays);

        // Deduct from wallet
        $newBalance = $currentBalance - $requiredAmount;
        $vendor->update([
            'wallet_balance' => $newBalance,
        ]);

        // Mark banner as paid and set run dates (same as admin approval timing)
        VendorBanner::where('id', $banner->id)->update([
            'payment_status' => 'paid',
            'transaction_id' => 'WALLET-' . $banner->id . '-' . time(),
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ]);

        \Log::info('Banner payment processed from vendor wallet', [
            'banner_id' => $banner->id,
            'banner_slot_id' => $banner->banner_slot_id,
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
            return back()->withErrors(['payment' => 'Payment initialization failed: ' . $e->getMessage()]);
        } catch (\Exception $e) {
            \Log::error('Stripe banner payment initialization error: ' . $e->getMessage());
            return back()->withErrors(['payment' => 'Payment initialization failed. Please try again.']);
        }
    }

    private function initializeFlutterwavePayment(Request $request, VendorBanner $banner, BannerSlotPricing $pricing, $user)
    {
        $secretKey = PaymentGatewayService::getFlutterwaveSecretKey();
        $publicKey = PaymentGatewayService::getFlutterwavePublicKey();

        if (empty($secretKey) || empty($publicKey)) {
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
                }
                $errorMsg = $result['message'] ?? 'Failed to initialize payment. Please try again.';
                return back()->withErrors(['payment' => $errorMsg]);
            }
            $errorMsg = $result['message'] ?? 'Payment initialization failed. Please try again.';
            return back()->withErrors(['payment' => $errorMsg]);
        } catch (\Exception $e) {
            \Log::error('Flutterwave banner payment initialization error: ' . $e->getMessage());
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
                $durationDays = (int) ($banner->duration_days ?? 30);
                $startsAt = Carbon::now();
                $endsAt = $startsAt->copy()->addDays($durationDays);
                VendorBanner::where('id', $banner->id)->update([
                    'payment_status' => 'paid',
                    'transaction_id' => $session->id,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                ]);

                return redirect()->route('vendor.banner-promotions.index')
                    ->with('success', 'Payment successful! Your banner submission is now pending admin approval.');
            } else {
                // Payment not successful – keep unpaid banner so vendor can retry
                return redirect()->route('vendor.banner-promotions.index')
                    ->withErrors(['payment' => 'Payment was not successful. Please try again.']);
            }
        } catch (\Exception $e) {
            \Log::error('Stripe banner payment callback error: ' . $e->getMessage());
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
                
                // Verify amount matches (allow small float difference)
                $amountPaid = (float) ($result['data']['amount'] ?? 0);
                $expectedAmount = (float) $banner->price;
                if ($expectedAmount <= 0 || abs($amountPaid - $expectedAmount) < 0.02) {
                    $durationDays = (int) ($banner->duration_days ?? 30);
                    $startsAt = Carbon::now();
                    $endsAt = $startsAt->copy()->addDays($durationDays);
                    VendorBanner::where('id', $banner->id)->update([
                        'payment_status' => 'paid',
                        'transaction_id' => $result['data']['tx_ref'] ?? $txRef,
                        'starts_at' => $startsAt,
                        'ends_at' => $endsAt,
                    ]);

                    return redirect()->route('vendor.banner-promotions.index')
                        ->with('success', 'Payment successful! Your banner submission is now pending admin approval.');
                }
                return redirect()->route('vendor.banner-promotions.index')
                    ->withErrors(['payment' => 'Payment amount mismatch. Please contact support.']);
            }
            return redirect()->route('vendor.banner-promotions.index')
                ->withErrors(['payment' => 'Payment verification failed. Please try again.']);
        } catch (\Exception $e) {
            \Log::error('Flutterwave banner payment callback error: ' . $e->getMessage());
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

    /**
     * Show the banner customizer page
     */
    public function customizer(Request $request): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }

        // Get vendor products for button linking
        $products = VendorProduct::where('vendor_id', $vendor->id)
            ->select('id', 'name', 'slug')
            ->orderBy('name')
            ->get();

        // Get existing banner configuration ONLY from specific banner (not from vendor settings)
        $existingConfig = null;
        $bannerId = $request->input('banner_id');
        
        if ($bannerId) {
            // Load configuration from specific banner only
            $banner = VendorBanner::find($bannerId);
            if ($banner && $banner->vendor_id === $vendor->id) {
                // Load banner config if it exists
                $settings = $banner->settings ?? [];
                $existingConfig = $settings['banner_config'] ?? null;
            }
        }
        // If no banner_id, existingConfig remains null (blank state)

        // Extract dimensions from request (defaults for hero banner)
        $dimensions = [
            'desktop' => [
                'minWidth' => (int) $request->input('desktop_min_w', 800),
                'maxWidth' => (int) $request->input('desktop_max_w', 1200),
                'minHeight' => (int) $request->input('desktop_min_h', 350),
                'maxHeight' => (int) $request->input('desktop_max_h', 550),
            ],
            'mobile' => [
                'minWidth' => (int) $request->input('mobile_min_w', 360),
                'maxWidth' => (int) $request->input('mobile_max_w', 540),
                'minHeight' => (int) $request->input('mobile_min_h', 240),
                'maxHeight' => (int) $request->input('mobile_max_h', 360),
            ],
            'bannerId' => $bannerId,
            'slotCode' => $request->input('slot_code'),
        ];

        return Inertia::render('vendor/banner-customizer/Index', [
            'products' => $products,
            'existingConfig' => $existingConfig,
            'dimensions' => $dimensions,
        ]);
    }

    /**
     * Save banner configuration and create VendorBanner entry
     */
    public function saveCustomizer(Request $request)
    {
        try {
            $user = auth()->user();
            $vendor = $user->vendor;
            
            if (!$vendor) {
                return back()->withErrors(['error' => 'Vendor profile not found.']);
            }

            $validated = $request->validate([
                'slot_code' => 'required|string',
                'textElements' => 'required|string',
                'overlay' => 'required|string',
                'buttons' => 'required|string',
                'background_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
                'background_image_mobile' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
                'background_color' => 'nullable|string|max:7',
                'background_color_mobile' => 'nullable|string|max:7',
            ]);

            // Find banner slot
            $slot = BannerSlot::where('code', $validated['slot_code'])->first();
            if (!$slot) {
                return back()->withErrors(['error' => 'Invalid banner slot selected.']);
            }

            $desktopImage = $request->file('background_image');
            $backgroundColor = $request->input('background_color');
            $backgroundColorMobile = $request->input('background_color_mobile');

            // Desktop: require either image or background color
            if (!$desktopImage && empty(trim($backgroundColor ?? ''))) {
                return back()->withErrors(['error' => 'Please provide a desktop background image or background color.']);
            }

            // Parse JSON strings with validation
            $textElements = json_decode($validated['textElements'], true);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($textElements)) {
                return back()->withErrors(['error' => 'Invalid text elements data.']);
            }

            // Validate text elements (optional; when present validate each)
            foreach ($textElements as $index => $element) {
                if (isset($element['text']) && trim((string)($element['text'] ?? '')) === '') {
                    // Allow empty text; only validate format if present
                }
                if (isset($element['color']) && !preg_match('/^#[0-9A-Fa-f]{6}$/', $element['color'])) {
                    return back()->withErrors(['error' => "Text element " . ($index + 1) . " has invalid color format."]);
                }
                if (isset($element['x']) && (is_numeric($element['x']) && ($element['x'] < -10 || $element['x'] > 110))) {
                    return back()->withErrors(['error' => "Text element " . ($index + 1) . " X position must be between -10 and 110."]);
                }
                if (isset($element['y']) && (is_numeric($element['y']) && ($element['y'] < -10 || $element['y'] > 110))) {
                    return back()->withErrors(['error' => "Text element " . ($index + 1) . " Y position must be between -10 and 110."]);
                }
                if (isset($element['fontSize']) && ($element['fontSize'] < 8 || $element['fontSize'] > 200)) {
                    return back()->withErrors(['error' => "Text element " . ($index + 1) . " font size must be between 8 and 200px."]);
                }
            }

            $overlay = json_decode($validated['overlay'], true);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($overlay)) {
                return back()->withErrors(['error' => 'Invalid overlay data.']);
            }

            $buttons = json_decode($validated['buttons'], true);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($buttons)) {
                return back()->withErrors(['error' => 'Invalid buttons data.']);
            }

            if (count($buttons) > 2) {
                return back()->withErrors(['buttons' => 'Maximum 2 buttons allowed.']);
            }

            // Validate and store desktop image when provided
            $desktopImagePath = null;
            if ($desktopImage) {
                $this->validateImageDimensions($desktopImage, [
                    $slot->desktop_width_min,
                    $slot->desktop_width_max,
                    $slot->desktop_height_min,
                    $slot->desktop_height_max,
                ], 'background_image');
                $desktopImagePath = $desktopImage->store('vendor-banners', 'public');
            }

            $mobileImage = $request->file('background_image_mobile');
            $mobileImagePath = null;
            if ($mobileImage) {
                $mobileBounds = ($slot->code ?? '') === 'MOTIF_HERO'
                    ? [380, 380, 220, 220]
                    : (($slot->code ?? '') === 'HERO_MAIN_SLIDER'
                        ? [380, 380, 550, 550]
                        : [$slot->mobile_width_min, $slot->mobile_width_max, $slot->mobile_height_min, $slot->mobile_height_max]);
                $this->validateImageDimensions($mobileImage, $mobileBounds, 'background_image_mobile');
                $mobileImagePath = $mobileImage->store('vendor-banners', 'public');
            } elseif (($slot->code ?? '') !== 'MOTIF_HERO' && $slot->mobile_width_min && !$mobileImage && empty(trim($backgroundColorMobile ?? ''))) {
                return back()->withErrors(['background_image_mobile' => 'Mobile banner image or background color is required for this slot.']);
            }

            // Extract title from first text element for banner title
            $title = !empty($textElements) && isset($textElements[0]['text']) 
                ? substr(strip_tags($textElements[0]['text']), 0, 255) 
                : 'Custom Banner';

            // Extract subtitle from second text element if available
            $subtitle = count($textElements) > 1 && isset($textElements[1]['text'])
                ? substr(strip_tags($textElements[1]['text']), 0, 255)
                : null;

            // Extract button text from first button if available
            $buttonText = !empty($buttons) && isset($buttons[0]['text'])
                ? substr($buttons[0]['text'], 0, 100)
                : null;

            // Extract button link from first button if available
            $buttonLink = null;
            if (!empty($buttons) && isset($buttons[0])) {
                $firstButton = $buttons[0];
                if (isset($firstButton['link'])) {
                    $buttonLink = substr($firstButton['link'], 0, 500);
                } elseif (isset($firstButton['linkType']) && $firstButton['linkType'] === 'product' && isset($firstButton['productId'])) {
                    // Get product slug if productId is provided
                    $product = VendorProduct::find($firstButton['productId']);
                    if ($product) {
                        $buttonLink = '/products/' . $product->slug;
                    }
                } elseif (isset($firstButton['linkType']) && $firstButton['linkType'] === 'url' && isset($firstButton['url'])) {
                    $buttonLink = substr($firstButton['url'], 0, 500);
                }
            }

            // Build full configuration object for settings
            $bannerConfig = [
                'textElements' => $textElements,
                'overlay' => $overlay,
                'buttons' => $buttons,
                'background_image' => $desktopImagePath,
                'background_image_mobile' => $mobileImagePath,
                'background_color' => preg_match('/^#[0-9A-Fa-f]{6}$/', $backgroundColor ?? '') ? $backgroundColor : null,
                'background_color_mobile' => preg_match('/^#[0-9A-Fa-f]{6}$/', $backgroundColorMobile ?? '') ? $backgroundColorMobile : null,
            ];

            // MOTIF_HERO: free storefront hero – no payment; save and redirect to storefront to activate
            $isMotifHero = ($slot->code ?? '') === 'MOTIF_HERO';
            $pricing = $slot->pricings()->where('is_active', true)->orderBy('display_order')->orderBy('duration_days')->first();
            $durationDays = $pricing ? (int) $pricing->duration_days : 365;
            $price = $isMotifHero ? 0 : (($pricing ? (float) $pricing->price : 0));
            $startsAt = Carbon::now();
            $endsAt = $startsAt->copy()->addDays($durationDays);

            $banner = VendorBanner::create([
                'vendor_id' => $vendor->id,
                'banner_slot_id' => $slot->id,
                'title' => $title,
                'subtitle' => $subtitle,
                'button_text' => $buttonText,
                'button_link' => $buttonLink,
                'desktop_image' => $desktopImagePath,
                'mobile_image' => $mobileImagePath,
                'duration_days' => $durationDays,
                'price' => $price,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => $isMotifHero ? 'approved' : 'pending',
                'payment_status' => $isMotifHero ? 'paid' : 'unpaid',
                'payment_method' => 'wallet',
                'transaction_id' => $isMotifHero ? ('MOTIF-' . $slot->id . '-' . time()) : null,
                'settings' => ['banner_config' => $bannerConfig],
            ]);

            if ($isMotifHero) {
                return redirect()->route('vendor.storefront.index')
                    ->with('success', 'Motif hero banner saved! Go to Motif customization and activate it to show on your storefront.');
            }
            return redirect()->route('vendor.banner-promotions.index')
                ->with('success', 'Banner design saved successfully! It will appear in your submissions once you complete payment.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Return validation errors properly formatted for Inertia
            return back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            // Log the error for debugging
            \Log::error('Banner customizer save error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all(),
            ]);
            
            // Return user-friendly error message
            return back()->withErrors([
                'error' => 'Failed to save banner configuration: ' . $e->getMessage()
            ])->withInput();
        }
    }
}

