<?php

use App\Http\Controllers\Vendor\VendorDashboardController;
use App\Http\Controllers\Vendor\VendorProductController;
use App\Http\Controllers\Vendor\VendorOrderController;
use App\Http\Controllers\Vendor\VendorCouponController;
use App\Http\Controllers\Vendor\VendorEarningController;
use App\Http\Controllers\Vendor\VendorAnalyticsController;
use App\Http\Controllers\Vendor\VendorReviewController;
use App\Http\Controllers\Vendor\VendorMessageController;
use App\Http\Controllers\Vendor\VendorProfileController;
use App\Http\Controllers\Vendor\VendorAuthController;
use App\Http\Controllers\Vendor\VendorSubscriptionController;
use App\Http\Controllers\Vendor\VendorStorefrontController;
use App\Http\Controllers\Vendor\VendorBankAccountController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\HomeController;

Route::get('/', [HomeController::class, 'homepage2'])->name('home');
Route::get('/homepage', [HomeController::class, 'index'])->name('homepage.old');

// Public Pages
Route::get('/about', [\App\Http\Controllers\Public\PageController::class, 'about'])->name('about');
Route::get('/contact', [\App\Http\Controllers\Public\PageController::class, 'contact'])->name('contact');
Route::post('/contact', [\App\Http\Controllers\Public\PageController::class, 'submitContact'])->name('contact.submit');
Route::get('/cookie-policy', function () {
    return \Inertia\Inertia::render('public/CookiePolicy');
})->name('cookie.policy');

// Sponsored product tracking (click redirect + impression) – before /products/{slug} to avoid conflict
Route::get('/go/sponsored/{sponsoredProduct}', [\App\Http\Controllers\Public\SponsoredProductTrackingController::class, 'redirect'])
    ->name('go.sponsored');
Route::get('/sponsored-products/{sponsoredProduct}/impression', [\App\Http\Controllers\Public\SponsoredProductTrackingController::class, 'impression'])
    ->middleware('throttle:120,1')
    ->name('sponsored.impression');

// Public Product Routes
Route::get('/products', [\App\Http\Controllers\Public\ProductController::class, 'index'])->name('products.index');
Route::get('/products/autocomplete', [\App\Http\Controllers\Public\ProductController::class, 'autocomplete'])->name('products.autocomplete');
Route::get('/products/recommendations', [\App\Http\Controllers\Public\ProductController::class, 'recommendations'])->name('products.recommendations');
Route::get('/products/{slug}', [\App\Http\Controllers\Public\ProductController::class, 'show'])->name('product.show');

// Public Jobs Routes (accessible to everyone, no authentication required)
Route::get('/jobs', [\App\Http\Controllers\Public\JobsController::class, 'index'])->name('public.jobs.index');
Route::get('/jobs/{jobId}', [\App\Http\Controllers\Public\JobsController::class, 'show'])->name('public.jobs.show');

// Public Logistics Routes
Route::get('/logistics', [\App\Http\Controllers\Public\LogisticsController::class, 'index'])->name('logistics.index');

// Public Storefront Routes
Route::prefix('store')->name('storefront.')->middleware([\App\Http\Middleware\ApplyVendorDesign::class])->group(function () {
    Route::get('/{slug}', [\App\Http\Controllers\Public\StorefrontController::class, 'show'])->name('show');
    Route::get('/{slug}/category/custom/{id}', [\App\Http\Controllers\Public\StorefrontController::class, 'categoryCustom'])->name('category.custom');
    Route::get('/{slug}/category/{categorySlug}', [\App\Http\Controllers\Public\StorefrontController::class, 'category'])->name('category');
    Route::get('/{slug}/autocomplete', [\App\Http\Controllers\Public\StorefrontController::class, 'autocomplete'])->name('autocomplete');
});

// Newsletter Subscription (throttle: 5 per minute to prevent abuse)
Route::post('/newsletter/subscribe', [\App\Http\Controllers\Public\NewsletterController::class, 'subscribe'])
    ->middleware('throttle:5,1')
    ->name('newsletter.subscribe');

// Login route - redirects to buyer login
Route::middleware('guest')->group(function () {
    Route::get('/login', function () {
        return redirect()->route('buyer.login');
    })->name('login');
    Route::post('/login', function (\Illuminate\Http\Request $request) {
        return redirect()->route('buyer.login');
    });
});

// Flutterwave Payment Routes (public, no auth required for callback and webhook)
Route::get('/buyer/payment/callback', [\App\Http\Controllers\Buyer\PaymentController::class, 'callback'])->name('buyer.payment.callback');
Route::post('/buyer/payment/webhook', [\App\Http\Controllers\Buyer\PaymentController::class, 'webhook'])->name('buyer.payment.webhook');

// Checkout redirect: /checkout -> guest or buyer checkout based on auth
Route::get('/checkout', function () {
    if (auth()->check() && (auth()->user()->buyer || auth()->user()->role === 'buyer')) {
        return redirect()->route('buyer.cart.index');
    }
    return redirect()->route('guest.checkout.index');
})->name('checkout');

// Guest Cart Routes (no auth required)
Route::prefix('guest')->name('guest.')->group(function () {
    Route::get('/cart', [\App\Http\Controllers\Guest\GuestCartController::class, 'index'])->name('cart.index');
    Route::post('/cart', [\App\Http\Controllers\Guest\GuestCartController::class, 'store'])->name('cart.store');
    Route::put('/cart/{index}', [\App\Http\Controllers\Guest\GuestCartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/{index}', [\App\Http\Controllers\Guest\GuestCartController::class, 'destroy'])->name('cart.destroy');
    Route::post('/cart/clear', [\App\Http\Controllers\Guest\GuestCartController::class, 'clear'])->name('cart.clear');
    Route::get('/cart/count', [\App\Http\Controllers\Guest\GuestCartController::class, 'count'])->name('cart.count');
    Route::get('/location/approximate', [\App\Http\Controllers\Guest\GuestLocationController::class, 'approximate'])
        ->name('location.approximate');
    Route::post('/shipping/calculate', [\App\Http\Controllers\ShippingController::class, 'calculate'])
        ->middleware('throttle:60,1')
        ->name('shipping.calculate');
    Route::get('/checkout', [\App\Http\Controllers\Guest\GuestCheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [\App\Http\Controllers\Guest\GuestCheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/checkout/success', [\App\Http\Controllers\Guest\GuestCheckoutController::class, 'success'])->name('checkout.success');
    Route::match(['get', 'post'], '/payment/initialize', [\App\Http\Controllers\Guest\GuestPaymentController::class, 'initialize'])->name('payment.initialize');
    Route::get('/payment/callback', [\App\Http\Controllers\Guest\GuestPaymentController::class, 'callback'])->name('payment.callback');
    Route::get('/orders/track', [\App\Http\Controllers\Guest\GuestOrderTrackingController::class, 'track'])->name('orders.track');
});


// Vendor Authentication Routes (public, no auth required)
Route::prefix('vendor')->name('vendor.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [VendorAuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [VendorAuthController::class, 'login']);
        Route::get('/register', [VendorAuthController::class, 'showRegistrationForm'])->name('register');
        Route::post('/register', [VendorAuthController::class, 'register']);
    });
    
    Route::post('/logout', [VendorAuthController::class, 'logout'])->name('logout')->middleware('auth');
});

// Vendor Dashboard Routes
Route::middleware(['auth', \App\Http\Middleware\VendorMiddleware::class])->prefix('vendor')->name('vendor.')->group(function () {
    
    // Dashboard
    Route::get('/', [VendorDashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [VendorDashboardController::class, 'index'])->name('dashboard.index');
    
    // Products
   Route::get('/products', [VendorProductController::class, 'index'])
    ->name('products.index');

Route::get('/products/new', [VendorProductController::class, 'create'])
    ->name('products.create');

Route::post('/products', [VendorProductController::class, 'store'])
    ->middleware(\App\Http\Middleware\CheckVendorKyc::class)
    ->name('products.store');

Route::get('/products/import-export', function () {
    return Inertia::render('vendor/products/BulkImportExport');
})->name('products.import-export');
Route::post('/products/export', [VendorProductController::class, 'export'])->name('products.export');
Route::post('/products/import', [VendorProductController::class, 'import'])->name('products.import');
Route::get('/products/sample/{type?}', [VendorProductController::class, 'downloadSample'])->name('products.sample');
Route::get('/products/{vendorProduct}', [VendorProductController::class, 'show'])
    ->name('products.show');

Route::get('/products/edit/{vendorProduct}', [VendorProductController::class, 'edit'])
    ->name('products.edit');

Route::put('/products/{vendorProduct}', [VendorProductController::class, 'update'])
    ->name('products.update');

Route::delete('/products/{vendorProduct}', [VendorProductController::class, 'destroy'])
    ->name('products.destroy');



    
    // Orders
    Route::get('/orders', [VendorOrderController::class, 'index'])->name('orders.index');
    Route::patch('/orders/{orderId}/status', [VendorOrderController::class, 'updateStatus'])->name('orders.update-status');
    Route::get('/orders/returns-refunds', [\App\Http\Controllers\Vendor\VendorReturnController::class, 'index'])->name('orders.returns-refunds');
    Route::patch('/orders/returns/{vendorReturnRequest}', [\App\Http\Controllers\Vendor\VendorReturnController::class, 'update'])->name('orders.returns.update');
    Route::get('/orders/shipping-fulfillment', [\App\Http\Controllers\Vendor\VendorShippingController::class, 'index'])->name('orders.shipping-fulfillment');
    Route::post('/orders/shipping-zones', [\App\Http\Controllers\Vendor\VendorShippingController::class, 'storeZone'])->name('orders.shipping-zones.store');
    Route::post('/orders/shipping-methods', [\App\Http\Controllers\Vendor\VendorShippingController::class, 'storeMethod'])->name('orders.shipping-methods.store');
    Route::patch('/orders/shipping-methods/{vendorShippingMethod}', [\App\Http\Controllers\Vendor\VendorShippingController::class, 'updateMethod'])->name('orders.shipping-methods.update');
    Route::delete('/orders/shipping-methods/{vendorShippingMethod}', [\App\Http\Controllers\Vendor\VendorShippingController::class, 'destroyMethod'])->name('orders.shipping-methods.destroy');
    Route::get('/orders/disputes-tickets', [\App\Http\Controllers\Vendor\VendorDisputeController::class, 'index'])->name('orders.disputes-tickets');
    Route::post('/orders/disputes-tickets', [\App\Http\Controllers\Vendor\VendorDisputeController::class, 'store'])->name('orders.disputes-tickets.store');
    Route::patch('/orders/disputes-tickets/{vendorDisputeTicket}', [\App\Http\Controllers\Vendor\VendorDisputeController::class, 'update'])->name('orders.disputes-tickets.update');
    Route::get('/orders/{orderId}/receipt/download', [\App\Http\Controllers\Vendor\OrderReceiptController::class, 'download'])->name('orders.receipt.download');
    Route::post('/orders/rate-buyer', [\App\Http\Controllers\Vendor\VendorRatingController::class, 'rateBuyer'])->name('orders.rate-buyer');
    Route::post('/orders/rate-product', [\App\Http\Controllers\Vendor\VendorRatingController::class, 'rateProduct'])->name('orders.rate-product');
    Route::get('/orders/{vendorOrder}', [VendorOrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{orderId}', [VendorOrderController::class, 'show'])->name('orders.show');
    // Earnings & Payouts
    Route::get('/earnings', [VendorEarningController::class, 'index'])->name('earnings.index');
    Route::get('/earnings/payout-requests', [VendorEarningController::class, 'payoutRequests'])->name('earnings.payout-requests');
    Route::post('/earnings/payout-requests', [VendorEarningController::class, 'storePayoutRequest'])->name('earnings.payout-requests.store');
    Route::get('/earnings/payout-history', [VendorEarningController::class, 'payoutHistory'])->name('earnings.payout-history');
    Route::get('/earnings/invoices-statements', [VendorEarningController::class, 'invoicesStatements'])->name('earnings.invoices-statements');
    Route::post('/earnings/invoices-statements/generate', [VendorEarningController::class, 'generateInvoice'])->name('earnings.invoices-statements.generate');
    Route::get('/earnings/invoices-statements/{invoiceId}/download', [VendorEarningController::class, 'downloadInvoice'])->name('earnings.invoices-statements.download');
    
    // Coupons & Promotions
    Route::resource('coupons', VendorCouponController::class);
    Route::get('/coupons/create', [VendorCouponController::class, 'create'])->name('coupons.create');
    Route::get('/coupons/promotions-deals', function () {
        return Inertia::render('vendor/coupons/PromotionsDeals');
    })->name('coupons.promotions-deals');
    
    // Flash Sales
    Route::prefix('flash-sales')->name('flash-sales.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Vendor\VendorFlashSaleController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\Vendor\VendorFlashSaleController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\Vendor\VendorFlashSaleController::class, 'store'])->name('store');
        Route::get('/{flashSaleProduct}', [\App\Http\Controllers\Vendor\VendorFlashSaleController::class, 'show'])->name('show');
        Route::get('/{flashSaleProduct}/edit', [\App\Http\Controllers\Vendor\VendorFlashSaleController::class, 'edit'])->name('edit');
        Route::put('/{flashSaleProduct}', [\App\Http\Controllers\Vendor\VendorFlashSaleController::class, 'update'])->name('update');
        Route::delete('/{flashSaleProduct}', [\App\Http\Controllers\Vendor\VendorFlashSaleController::class, 'destroy'])->name('destroy');
    });
    
    // Product Promotions
    Route::get('/promotions', [\App\Http\Controllers\Vendor\VendorProductPromotionController::class, 'index'])->name('promotions.index');
    Route::get('/products/{productId}/promote', [\App\Http\Controllers\Vendor\VendorProductPromotionController::class, 'create'])->name('promotions.create');
    Route::post('/products/{productId}/promote', [\App\Http\Controllers\Vendor\VendorProductPromotionController::class, 'store'])->name('promotions.store');
    
    // Order Delivery to Platform
    Route::get('/orders/delivery', [\App\Http\Controllers\Vendor\VendorOrderDeliveryController::class, 'index'])->name('orders.delivery.index');
    Route::post('/orders/{orderId}/mark-delivered', [\App\Http\Controllers\Vendor\VendorOrderDeliveryController::class, 'markDelivered'])->name('orders.mark-delivered');
    
    // Analytics & Reports
    Route::get('/analytics/sales-reports', [VendorAnalyticsController::class, 'salesReports'])->name('analytics.sales-reports');
    Route::get('/analytics/top-products', [VendorAnalyticsController::class, 'topProducts'])->name('analytics.top-products');
    Route::get('/analytics/customer-insights', [VendorAnalyticsController::class, 'customerInsights'])->name('analytics.customer-insights');
    Route::get('/analytics/commission-reports', [VendorAnalyticsController::class, 'commissionReports'])->name('analytics.commission-reports');
    
    // Storefront & Branding
    Route::get('/storefront', [VendorStorefrontController::class, 'index'])->name('storefront.index');
    Route::post('/storefront', [VendorStorefrontController::class, 'update'])->name('storefront.update');

    // Banner Promotions
    Route::get('/banner-promotions', [\App\Http\Controllers\Vendor\VendorBannerController::class, 'index'])->name('banner-promotions.index');
    Route::post('/banner-promotions', [\App\Http\Controllers\Vendor\VendorBannerController::class, 'store'])->name('banner-promotions.store');
    Route::put('/banner-promotions/{banner}', [\App\Http\Controllers\Vendor\VendorBannerController::class, 'update'])->name('banner-promotions.update');
    Route::post('/banner-promotions/{banner}/pay', [\App\Http\Controllers\Vendor\VendorBannerController::class, 'pay'])->name('banner-promotions.pay');
    Route::post('/banner-promotions/{banner}/resubmit', [\App\Http\Controllers\Vendor\VendorBannerController::class, 'resubmit'])->name('banner-promotions.resubmit');
    Route::get('/banner-promotions/{banner}/payment/callback', [\App\Http\Controllers\Vendor\VendorBannerController::class, 'paymentCallback'])->name('banner.payment.callback');
    Route::delete('/banner-promotions/{banner}', [\App\Http\Controllers\Vendor\VendorBannerController::class, 'destroy'])->name('banner-promotions.destroy');

    // Sponsored Products (vendor pays to sponsor a product)
    Route::get('/sponsored-products', [\App\Http\Controllers\Vendor\VendorSponsoredProductController::class, 'index'])->name('sponsored-products.index');
    Route::post('/sponsored-products/pay', [\App\Http\Controllers\Vendor\VendorSponsoredProductController::class, 'pay'])->name('sponsored-products.pay');
    Route::get('/sponsored-products/payment/callback', [\App\Http\Controllers\Vendor\VendorSponsoredProductController::class, 'paymentCallback'])->name('sponsored-products.payment.callback');
    
    // Banner Customizer
    Route::get('/banner-customizer', [\App\Http\Controllers\Vendor\VendorBannerController::class, 'customizer'])->name('banner-customizer.index');
    Route::post('/banner-customizer/save', [\App\Http\Controllers\Vendor\VendorBannerController::class, 'saveCustomizer'])->name('banner-customizer.save');
    
    // Reviews & Ratings
    Route::get('/reviews', fn () => redirect()->route('vendor.reviews.product-reviews'))->name('reviews.index');
    Route::get('/reviews/product-reviews', [VendorReviewController::class, 'index'])->name('reviews.product-reviews');
    Route::post('/reviews/{vendorProductReview}/respond', [VendorReviewController::class, 'respond'])->name('reviews.respond');
    Route::post('/reviews/{vendorProductReview}/approve', [VendorReviewController::class, 'approve'])->name('reviews.approve');
    Route::post('/reviews/{vendorProductReview}/hide', [VendorReviewController::class, 'hide'])->name('reviews.hide');
    Route::get('/reviews/vendor-ratings', [\App\Http\Controllers\Vendor\VendorRatingsController::class, 'index'])->name('reviews.vendor-ratings');
    Route::get('/reviews/review-analytics', [\App\Http\Controllers\Vendor\ReviewAnalyticsController::class, 'index'])->name('reviews.review-analytics');
    
    // Messages & Support
    Route::get('/messages/buyer-messages', [VendorMessageController::class, 'buyerMessages'])->name('messages.buyer-messages');
    Route::get('/messages/buyer/{buyerId}', [VendorMessageController::class, 'buyerConversation'])->name('messages.buyer');
    Route::post('/messages', [VendorMessageController::class, 'store'])->name('messages.store');
    Route::post('/messages/{vendorMessage}/mark-read', [VendorMessageController::class, 'markAsRead'])->name('messages.mark-read');
    Route::get('/messages/support-tickets', [\App\Http\Controllers\Vendor\VendorSupportTicketController::class, 'index'])->name('messages.support-tickets');
    Route::get('/messages/notifications', [\App\Http\Controllers\Vendor\VendorNotificationController::class, 'index'])->name('messages.notifications');
    Route::post('/messages/notifications/{vendorNotification}/mark-read', [\App\Http\Controllers\Vendor\VendorNotificationController::class, 'markAsRead'])->name('messages.notifications.mark-read');
    Route::post('/messages/notifications/mark-all-read', [\App\Http\Controllers\Vendor\VendorNotificationController::class, 'markAllAsRead'])->name('messages.notifications.mark-all-read');
    Route::delete('/messages/notifications/{vendorNotification}', [\App\Http\Controllers\Vendor\VendorNotificationController::class, 'destroy'])->name('messages.notifications.destroy');
    
    // KYC Verification
    Route::get('/kyc', [\App\Http\Controllers\Vendor\VendorKycController::class, 'index'])->name('kyc.index');
    Route::post('/kyc', [\App\Http\Controllers\Vendor\VendorKycController::class, 'store'])->name('kyc.store');
    
    // Account Settings
    Route::get('/profile', [VendorProfileController::class, 'show'])->name('profile.show');
    Route::patch('/profile', [VendorProfileController::class, 'update'])->name('profile.update');
    Route::get('/account/security', function () {
        return Inertia::render('vendor/Security');
    })->name('account.security');
    Route::get('/account/bank-payment', [VendorBankAccountController::class, 'index'])->name('account.bank-payment');
    Route::post('/account/bank-payment', [VendorBankAccountController::class, 'store'])->name('account.bank-payment.store');
    Route::post('/account/bank-payment/{bankAccount}/set-default', [VendorBankAccountController::class, 'setDefault'])->name('account.bank-payment.set-default');
    Route::delete('/account/bank-payment/{bankAccount}', [VendorBankAccountController::class, 'destroy'])->name('account.bank-payment.destroy');
    // Subscription (standalone menu)
    Route::get('/subscription', [VendorSubscriptionController::class, 'index'])->name('subscription.index');
    Route::post('/subscription/subscribe', [VendorSubscriptionController::class, 'subscribe'])->name('subscription.subscribe');
    Route::post('/subscription/cancel', [VendorSubscriptionController::class, 'cancel'])->name('subscription.cancel');
    
    // Subscription (under profile - keep for backward compatibility)
    Route::get('/profile/subscription', [VendorSubscriptionController::class, 'index'])->name('profile.subscription');
    Route::post('/profile/subscription/subscribe', [VendorSubscriptionController::class, 'subscribe'])->name('profile.subscription.subscribe');
    Route::post('/profile/subscription/cancel', [VendorSubscriptionController::class, 'cancel'])->name('profile.subscription.cancel');
    
    // Jobs
    Route::get('/jobs', [\App\Http\Controllers\Vendor\VendorJobController::class, 'index'])->name('jobs.index');
    Route::get('/jobs/create', [\App\Http\Controllers\Vendor\VendorJobController::class, 'create'])->name('jobs.create');
    Route::get('/jobs/{vendorJob}/edit', [\App\Http\Controllers\Vendor\VendorJobController::class, 'edit'])->name('jobs.edit');
    Route::post('/jobs', [\App\Http\Controllers\Vendor\VendorJobController::class, 'store'])
        ->middleware(\App\Http\Middleware\CheckVendorKyc::class)
        ->name('jobs.store');
    Route::put('/jobs/{vendorJob}', [\App\Http\Controllers\Vendor\VendorJobController::class, 'update'])->name('jobs.update');
    Route::delete('/jobs/{vendorJob}', [\App\Http\Controllers\Vendor\VendorJobController::class, 'destroy'])->name('jobs.destroy');
    Route::patch('/jobs/{vendorJob}/toggle-status', [\App\Http\Controllers\Vendor\VendorJobController::class, 'toggleStatus'])->name('jobs.toggle-status');
    Route::get('/jobs/{vendorJob}/applications', [\App\Http\Controllers\Vendor\VendorJobController::class, 'showApplications'])->name('jobs.applications');
    Route::get('/jobs/{vendorJob}/payment', [\App\Http\Controllers\Vendor\VendorJobPaymentController::class, 'show'])->name('jobs.payment');
    Route::post('/jobs/{vendorJob}/payment/initialize', [\App\Http\Controllers\Vendor\VendorJobPaymentController::class, 'initialize'])->name('jobs.payment.initialize');
    Route::get('/jobs/payment/callback', [\App\Http\Controllers\Vendor\VendorJobPaymentController::class, 'callback'])->name('jobs.payment.callback');
    
    // Advanced Features
    Route::get('/advanced/affiliate-referral', function () {
        return Inertia::render('vendor/advanced/AffiliateReferral');
    })->name('advanced.affiliate-referral');
    Route::get('/advanced/api-keys', function () {
        return Inertia::render('vendor/advanced/ApiKeysIntegrations');
    })->name('advanced.api-keys');
});

// require __DIR__ . '/buyer.php';
// require __DIR__ . '/logistics.php';


