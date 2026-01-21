<?php

use App\Http\Controllers\Logistics\LogisticsAuthController;
use App\Http\Controllers\Logistics\LogisticsDashboardController;
use App\Http\Controllers\Logistics\LogisticsOrderController;
use App\Http\Controllers\Logistics\LogisticsVehicleController;
use App\Http\Controllers\Logistics\LogisticsWalletController;
use App\Http\Controllers\Logistics\LogisticsRatingController;
use App\Http\Controllers\Logistics\LogisticsDisputeController;
use App\Http\Controllers\Logistics\LogisticsReferralController;
use App\Http\Controllers\Logistics\LogisticsNotificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Logistics Routes
|--------------------------------------------------------------------------
*/

// Logistics Authentication Routes (public)
Route::prefix('logistics')->name('logistics.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [LogisticsAuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [LogisticsAuthController::class, 'login']);
        
        Route::get('/register', [LogisticsAuthController::class, 'showRegistrationForm'])->name('register');
        Route::post('/register', [LogisticsAuthController::class, 'register']);
    });
    
    Route::post('/logout', [LogisticsAuthController::class, 'logout'])->name('logout')->middleware('auth');
});

// Logistics Dashboard Routes (protected)
Route::middleware(['auth', 'logistics'])->prefix('logistics')->name('logistics.')->group(function () {
    
    // Dashboard - removed '/' route to allow public /logistics route
    Route::get('/dashboard', [LogisticsDashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/index', [LogisticsDashboardController::class, 'index'])->name('dashboard.index');
    
    // Pending Approval Page
    Route::get('/pending', [LogisticsDashboardController::class, 'pending'])->name('pending');
    
    // KYC Verification
    Route::get('/kyc', [LogisticsDashboardController::class, 'showKycForm'])->name('kyc');
    Route::post('/kyc', [LogisticsDashboardController::class, 'submitKyc'])->name('kyc.submit');
    
    // Orders
    Route::get('/orders', [LogisticsOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/available', [LogisticsOrderController::class, 'available'])->name('orders.available');
    Route::get('/orders/{order}', [LogisticsOrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/accept', [LogisticsOrderController::class, 'accept'])->name('orders.accept');
    Route::post('/orders/{order}/reject', [LogisticsOrderController::class, 'reject'])->name('orders.reject');
    Route::post('/orders/{order}/negotiate-price', [LogisticsOrderController::class, 'negotiatePrice'])->name('orders.negotiate-price');
    Route::post('/orders/{order}/update-status', [LogisticsOrderController::class, 'updateStatus'])->name('orders.update-status');
    Route::post('/orders/{order}/complete', [LogisticsOrderController::class, 'complete'])->name('orders.complete');
    
    // Vehicles
    Route::resource('vehicles', LogisticsVehicleController::class);
    Route::post('/vehicles/{vehicle}/approve', [LogisticsVehicleController::class, 'requestApproval'])->name('vehicles.request-approval');
    
    // Wallet
    Route::get('/wallet', [LogisticsWalletController::class, 'index'])->name('wallet.index');
    Route::get('/wallet/transactions', [LogisticsWalletController::class, 'transactions'])->name('wallet.transactions');
    Route::post('/wallet/withdraw', [LogisticsWalletController::class, 'withdraw'])->name('wallet.withdraw');
    Route::get('/wallet/earnings', [LogisticsWalletController::class, 'earnings'])->name('wallet.earnings');
    
    // Ratings & Reviews
    Route::get('/ratings', [LogisticsRatingController::class, 'index'])->name('ratings.index');
    
    // Disputes
    Route::get('/disputes', [LogisticsDisputeController::class, 'index'])->name('disputes.index');
    Route::get('/disputes/{dispute}', [LogisticsDisputeController::class, 'show'])->name('disputes.show');
    Route::post('/disputes', [LogisticsDisputeController::class, 'store'])->name('disputes.store');
    
    // Referrals
    Route::get('/referrals', [LogisticsReferralController::class, 'index'])->name('referrals.index');
    Route::get('/referrals/stats', [LogisticsReferralController::class, 'stats'])->name('referrals.stats');
    
    // Notifications
    Route::get('/notifications', [LogisticsNotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/mark-read', [LogisticsNotificationController::class, 'markAsRead'])->name('notifications.mark-read');
    Route::post('/notifications/mark-all-read', [LogisticsNotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
    
    // Settings
    Route::get('/settings', [LogisticsDashboardController::class, 'settings'])->name('settings');
    Route::put('/settings/profile', [LogisticsDashboardController::class, 'updateProfile'])->name('settings.update-profile');
    Route::put('/settings/availability', [LogisticsDashboardController::class, 'updateAvailability'])->name('settings.update-availability');
    Route::put('/settings/password', [LogisticsDashboardController::class, 'changePassword'])->name('settings.update-password');
    
    // Verification
    Route::post('/verify/email/send', [LogisticsDashboardController::class, 'sendEmailVerification'])->name('verify.email.send');
    Route::post('/verify/phone/send-otp', [LogisticsDashboardController::class, 'sendPhoneVerificationOtp'])->name('verify.phone.send-otp');
    Route::post('/verify/phone', [LogisticsDashboardController::class, 'verifyPhone'])->name('verify.phone');
});

