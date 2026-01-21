<?php

use App\Http\Controllers\Buyer\BuyerAuthController;
use App\Http\Controllers\Buyer\BuyerDashboardController;
use App\Http\Controllers\Buyer\BuyerOrderController;
use App\Http\Controllers\Buyer\BuyerAddressController;
use App\Http\Controllers\Buyer\BuyerMessageController;
use App\Http\Controllers\Buyer\BuyerWalletController;
use App\Http\Controllers\Buyer\BuyerRatingController;
use App\Http\Controllers\Buyer\BuyerJobController;
use App\Http\Controllers\Buyer\BuyerNotificationController;
use App\Http\Controllers\Buyer\BuyerSettingsController;
use App\Http\Controllers\Buyer\BuyerSupportController;
use App\Http\Controllers\Buyer\BuyerReferralController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Buyer Routes
|--------------------------------------------------------------------------
*/

// Buyer Authentication Routes (public, no auth required)
Route::prefix('buyer')->name('buyer.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [BuyerAuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [BuyerAuthController::class, 'login']);
        Route::get('/register', [BuyerAuthController::class, 'showRegistrationForm'])->name('register');
        Route::post('/register', [BuyerAuthController::class, 'register']);
        
        // Google OAuth
        Route::get('/auth/google', [BuyerAuthController::class, 'redirectToGoogle'])->name('auth.google');
        Route::get('/auth/google/callback', [BuyerAuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
    });
    
    Route::post('/logout', [BuyerAuthController::class, 'logout'])->name('logout')->middleware('auth');
});

// Buyer Dashboard Routes (protected)
Route::middleware(['auth', \App\Http\Middleware\BuyerMiddleware::class])->prefix('buyer')->name('buyer.')->group(function () {
    
    // Dashboard
    Route::get('/', [BuyerDashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [BuyerDashboardController::class, 'index'])->name('dashboard.index');
    
    // Orders
    Route::get('/orders', [BuyerOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [BuyerOrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/confirm-delivery', [BuyerOrderController::class, 'confirmDelivery'])->name('orders.confirm-delivery');
    Route::post('/orders/{order}/track', [BuyerOrderController::class, 'track'])->name('orders.track');
    
    // Cart
    Route::get('/cart', [\App\Http\Controllers\Buyer\BuyerCartController::class, 'index'])->name('cart.index');
    Route::post('/cart', [\App\Http\Controllers\Buyer\BuyerCartController::class, 'store'])->name('cart.store');
    Route::put('/cart/{cart}', [\App\Http\Controllers\Buyer\BuyerCartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/{cart}', [\App\Http\Controllers\Buyer\BuyerCartController::class, 'destroy'])->name('cart.destroy');
    Route::post('/cart/clear', [\App\Http\Controllers\Buyer\BuyerCartController::class, 'clear'])->name('cart.clear');
    Route::post('/cart/validate-coupon', [\App\Http\Controllers\Buyer\BuyerCartController::class, 'validateCoupon'])->name('cart.validate-coupon');
    Route::post('/cart/checkout', [\App\Http\Controllers\Buyer\BuyerCartController::class, 'checkout'])->name('cart.checkout');
    
    // Payment
    Route::match(['get', 'post'], '/payment/initialize', [\App\Http\Controllers\Buyer\PaymentController::class, 'initialize'])->name('payment.initialize');
    Route::get('/payment/stripe/callback', [\App\Http\Controllers\Buyer\PaymentController::class, 'stripeCallback'])->name('payment.stripe.callback');
    Route::get('/payment/callback', [\App\Http\Controllers\Buyer\PaymentController::class, 'callback'])->name('payment.callback');
    
    // Order Payment
    Route::post('/orders/{order}/pay', [\App\Http\Controllers\Buyer\PaymentController::class, 'payOrder'])->name('orders.pay');
    Route::get('/orders/{order}/payment/callback', [\App\Http\Controllers\Buyer\PaymentController::class, 'orderPaymentCallback'])->name('payment.order.callback');
    
    // Favorites
    Route::post('/favorites/toggle', [\App\Http\Controllers\Buyer\BuyerFavoriteController::class, 'toggle'])->name('favorites.toggle');
    Route::get('/favorites', [\App\Http\Controllers\Buyer\BuyerFavoriteController::class, 'index'])->name('favorites.index');
    Route::delete('/favorites/{id}', [\App\Http\Controllers\Buyer\BuyerFavoriteController::class, 'destroy'])->name('favorites.destroy');
    
    // Compare
    Route::post('/compare/toggle', [\App\Http\Controllers\Buyer\BuyerCompareController::class, 'toggle'])->name('compare.toggle');
    Route::get('/compare', [\App\Http\Controllers\Buyer\BuyerCompareController::class, 'index'])->name('compare.index');
    Route::delete('/compare/{id}', [\App\Http\Controllers\Buyer\BuyerCompareController::class, 'destroy'])->name('compare.destroy');
    
    // Addresses
    Route::resource('addresses', BuyerAddressController::class);
    
    // Messages
    Route::get('/messages', [BuyerMessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/order/{orderId}', [BuyerMessageController::class, 'orderMessages'])->name('messages.order');
    Route::get('/messages/vendor/{vendorId}', [BuyerMessageController::class, 'vendorConversation'])->name('messages.vendor');
    Route::get('/messages/logistics/{logisticsId}', [BuyerMessageController::class, 'logisticsConversation'])->name('messages.logistics');
    Route::post('/messages/start-conversation', [BuyerMessageController::class, 'startConversation'])->name('messages.start-conversation');
    Route::post('/messages', [BuyerMessageController::class, 'store'])->name('messages.store');
    Route::post('/messages/{message}/mark-read', [BuyerMessageController::class, 'markAsRead'])->name('messages.mark-read');
    
    // Wallet
    Route::get('/wallet', [BuyerWalletController::class, 'index'])->name('wallet.index');
    Route::post('/wallet/fund', [BuyerWalletController::class, 'fund'])->name('wallet.fund');
    Route::get('/wallet/callback/{method}', [BuyerWalletController::class, 'callback'])->name('wallet.callback');
    Route::get('/wallet/transactions', [BuyerWalletController::class, 'transactions'])->name('wallet.transactions');
    
    // Ratings & Reviews
    Route::get('/ratings', [BuyerRatingController::class, 'index'])->name('ratings.index');
    Route::post('/ratings', [BuyerRatingController::class, 'store'])->name('ratings.store');
    Route::put('/ratings/{rating}', [BuyerRatingController::class, 'update'])->name('ratings.update');
    Route::delete('/ratings/{rating}', [BuyerRatingController::class, 'destroy'])->name('ratings.destroy');
    
    // Product Reviews
    Route::post('/product-reviews', [\App\Http\Controllers\Buyer\BuyerProductReviewController::class, 'store'])->name('product-reviews.store');
    Route::put('/product-reviews/{vendorProductReview}', [\App\Http\Controllers\Buyer\BuyerProductReviewController::class, 'update'])->name('product-reviews.update');
    Route::delete('/product-reviews/{vendorProductReview}', [\App\Http\Controllers\Buyer\BuyerProductReviewController::class, 'destroy'])->name('product-reviews.destroy');
    
    // Jobs (buyer-specific routes - these are protected and require authentication)
    // Routes are already prefixed with /buyer, so /jobs becomes /buyer/jobs
    Route::get('/jobs', [BuyerJobController::class, 'index'])->name('jobs.index');
    Route::get('/jobs/{jobId}', [BuyerJobController::class, 'show'])->name('jobs.show');
    Route::get('/jobs/{jobId}/apply', [BuyerJobController::class, 'showApplyForm'])->name('jobs.apply.show');
    Route::post('/jobs/{jobId}/apply', [BuyerJobController::class, 'apply'])->name('jobs.apply');
    Route::get('/jobs/applications', [BuyerJobController::class, 'applications'])->name('jobs.applications');
    Route::get('/jobs/applications/{applicationId}', [BuyerJobController::class, 'applicationDetail'])->name('jobs.application-detail');
    
    // Files
    Route::get('/files', [\App\Http\Controllers\Buyer\BuyerFileController::class, 'index'])->name('files.index');
    Route::post('/files', [\App\Http\Controllers\Buyer\BuyerFileController::class, 'store'])->name('files.store');
    Route::delete('/files/{buyerFile}', [\App\Http\Controllers\Buyer\BuyerFileController::class, 'destroy'])->name('files.destroy');
    
    // Notifications
    Route::get('/notifications', [BuyerNotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/mark-read', [BuyerNotificationController::class, 'markAsRead'])->name('notifications.mark-read');
    Route::post('/notifications/mark-all-read', [BuyerNotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
    
    // Settings
    Route::get('/settings', [BuyerSettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings/profile', [BuyerSettingsController::class, 'updateProfile'])->name('settings.update-profile');
    Route::put('/settings/password', [BuyerSettingsController::class, 'updatePassword'])->name('settings.update-password');
    Route::put('/settings/privacy', [BuyerSettingsController::class, 'updatePrivacy'])->name('settings.update-privacy');
    
    // Support & Disputes
    Route::get('/support', [BuyerSupportController::class, 'index'])->name('support.index');
    Route::get('/support/disputes', [BuyerSupportController::class, 'disputes'])->name('support.disputes');
    Route::post('/support/disputes', [BuyerSupportController::class, 'createDispute'])->name('support.create-dispute');
    Route::get('/support/disputes/{dispute}', [BuyerSupportController::class, 'disputeDetail'])->name('support.dispute-detail');
    Route::post('/support/disputes/{dispute}/upload-evidence', [BuyerSupportController::class, 'uploadEvidence'])->name('support.upload-evidence');
    
    // Referrals
    Route::get('/referrals', [BuyerReferralController::class, 'index'])->name('referrals.index');
    Route::get('/referrals/stats', [BuyerReferralController::class, 'stats'])->name('referrals.stats');
    
    // Logistics Selection
    Route::get('/orders/{orderId}/select-logistics', [\App\Http\Controllers\Buyer\BuyerLogisticsController::class, 'selectLogistics'])->name('logistics.select');
    Route::get('/orders/{orderId}/logistics/{logisticsId}', [\App\Http\Controllers\Buyer\BuyerLogisticsController::class, 'showLogistics'])->name('logistics.show');
    Route::post('/orders/{orderId}/logistics/{logisticsId}/negotiate', [\App\Http\Controllers\Buyer\BuyerLogisticsController::class, 'negotiatePrice'])->name('logistics.negotiate');
    Route::post('/orders/{orderId}/logistics/{logisticsId}/select', [\App\Http\Controllers\Buyer\BuyerLogisticsController::class, 'selectAndPay'])->name('logistics.select-and-pay');
    Route::get('/orders/{orderId}/logistics/{logisticsOrderId}/payment', [\App\Http\Controllers\Buyer\BuyerLogisticsController::class, 'payment'])->name('logistics.payment');
    Route::post('/orders/{orderId}/logistics/{logisticsOrderId}/payment', [\App\Http\Controllers\Buyer\BuyerLogisticsController::class, 'processPayment'])->name('logistics.process-payment');
    
    // Digital Products
    Route::get('/products/{productId}/download', [\App\Http\Controllers\Buyer\BuyerDigitalProductController::class, 'download'])->name('digital-products.download');
    
    // Browsing History
    Route::get('/history', [\App\Http\Controllers\Buyer\BuyerProductHistoryController::class, 'index'])->name('history.index');
    Route::get('/history/today', [\App\Http\Controllers\Buyer\BuyerProductHistoryController::class, 'today'])->name('history.today');
    Route::post('/history/track', [\App\Http\Controllers\Buyer\BuyerProductHistoryController::class, 'track'])->name('history.track');
});

