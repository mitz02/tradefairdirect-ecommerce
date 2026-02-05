<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminVendorController;
use App\Http\Controllers\Admin\AdminBuyerController;
use App\Http\Controllers\Admin\AdminLogisticsController;
use App\Http\Controllers\Admin\AdminProductController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\AdminCouponController;
use App\Http\Controllers\Admin\AdminReportController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\Admin\AdminNotificationController;
use App\Http\Controllers\Admin\AdminJobController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminFlashSaleController;
use App\Http\Controllers\Admin\AdminSponsoredProductController;
use App\Http\Controllers\Admin\AdminVehicleController;
use App\Http\Controllers\Admin\VendorPackageController;
use Illuminate\Support\Facades\Route;

// Admin Authentication Routes (Public)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('/login', [AdminAuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'login'])->name('login.post');
    });

    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
});

// Admin Protected Routes
Route::prefix('admin')->name('admin.')->middleware(['auth:admin', 'admin'])->group(function () {
    // Dashboard
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard.index');

    // Vendors Management
    Route::prefix('vendors')->name('vendors.')->group(function () {
        Route::get('/', [AdminVendorController::class, 'index'])->name('index');
        Route::get('/applications', [AdminVendorController::class, 'applications'])->name('applications');
        Route::get('/{vendor}', [AdminVendorController::class, 'show'])->name('show');
        Route::post('/{vendor}/approve', [AdminVendorController::class, 'approve'])->name('approve');
        Route::post('/{vendor}/reject', [AdminVendorController::class, 'reject'])->name('reject');
        Route::post('/{vendor}/suspend', [AdminVendorController::class, 'suspend'])->name('suspend');
        Route::post('/{vendor}/activate', [AdminVendorController::class, 'activate'])->name('activate');
        Route::get('/{vendor}/payouts', [AdminVendorController::class, 'payouts'])->name('payouts');
    });

    // Vendor Packages Management
    Route::prefix('packages')->name('packages.')->group(function () {
        Route::get('/', [VendorPackageController::class, 'index'])->name('index');
        Route::get('/create', [VendorPackageController::class, 'create'])->name('create');
        Route::post('/', [VendorPackageController::class, 'store'])->name('store');
        Route::get('/{package}/edit', [VendorPackageController::class, 'edit'])->name('edit');
        Route::put('/{package}', [VendorPackageController::class, 'update'])->name('update');
        Route::delete('/{package}', [VendorPackageController::class, 'destroy'])->name('destroy');
    });

    // Buyers Management
    Route::prefix('buyers')->name('buyers.')->group(function () {
        Route::get('/', [AdminBuyerController::class, 'index'])->name('index');
        
        Route::post('/{buyer}/ban', [AdminBuyerController::class, 'ban'])->name('ban');
        Route::post('/{buyer}/unban', [AdminBuyerController::class, 'unban'])->name('unban');
        Route::get('/job-applications', [AdminBuyerController::class, 'jobApplications'])->name('job-applications');
        Route::get('/{buyer}', [AdminBuyerController::class, 'show'])->name('show');
    });

    // Logistics Management
    Route::prefix('logistics')->name('logistics.')->group(function () {
        Route::get('/', [AdminLogisticsController::class, 'index'])->name('index');
        Route::get('/{logisticsUser}', [AdminLogisticsController::class, 'show'])->name('show');
        Route::post('/{logisticsUser}/approve', [AdminLogisticsController::class, 'approve'])->name('approve');
        Route::post('/{logisticsUser}/reject', [AdminLogisticsController::class, 'reject'])->name('reject');
        Route::post('/{logisticsUser}/suspend', [AdminLogisticsController::class, 'suspend'])->name('suspend');
        Route::post('/{logisticsUser}/activate', [AdminLogisticsController::class, 'activate'])->name('activate');
    });

    // Vehicles Management
    Route::prefix('vehicles')->name('vehicles.')->group(function () {
        Route::post('/{vehicle}/approve', [AdminVehicleController::class, 'approve'])->name('approve');
        Route::post('/{vehicle}/reject', [AdminVehicleController::class, 'reject'])->name('reject');
    });

    // Products Management
    Route::prefix('products')->name('products.')->group(function () {
        Route::get('/', [AdminProductController::class, 'index'])->name('index');
        Route::get('/{product}', [AdminProductController::class, 'show'])->name('show');
        Route::post('/{product}/approve', [AdminProductController::class, 'approve'])->name('approve');
        Route::post('/{product}/reject', [AdminProductController::class, 'reject'])->name('reject');
        Route::post('/{product}/toggle-featured', [AdminProductController::class, 'toggleFeatured'])->name('toggle-featured');
        Route::post('/{product}/toggle-top', [AdminProductController::class, 'toggleTopProduct'])->name('toggle-top');
    });

    // Categories Management (Super Admin and Admin only)
    Route::prefix('categories')->name('categories.')->group(function () {
        Route::get('/', [AdminCategoryController::class, 'index'])->name('index');
        Route::get('/create', [AdminCategoryController::class, 'create'])->name('create');
        Route::post('/', [AdminCategoryController::class, 'store'])->name('store');
        Route::get('/{category}', [AdminCategoryController::class, 'show'])->name('show');
        Route::get('/{category}/edit', [AdminCategoryController::class, 'edit'])->name('edit');
        Route::put('/{category}', [AdminCategoryController::class, 'update'])->name('update');
        Route::delete('/{category}', [AdminCategoryController::class, 'destroy'])->name('destroy');
        Route::get('/{category}/products/add', [AdminCategoryController::class, 'addProductsForm'])->name('products.add-form');
        Route::post('/{category}/products', [AdminCategoryController::class, 'addProducts'])->name('products.add');
        Route::delete('/{category}/products/{productId}', [AdminCategoryController::class, 'removeProduct'])->name('products.remove');
    });

    // Flash Sales Management (Single instance)
    Route::prefix('flash-sales')->name('flash-sales.')->group(function () {
        // Redirect root to edit page - no Vue component needed
        Route::get('/', [AdminFlashSaleController::class, 'edit'])->name('index');
        Route::get('/edit', [AdminFlashSaleController::class, 'edit'])->name('edit');
        Route::put('/update', [AdminFlashSaleController::class, 'update'])->name('update');
        Route::post('/products/{flashSaleProduct}/approve', [AdminFlashSaleController::class, 'approveProduct'])->name('products.approve');
        Route::post('/products/{flashSaleProduct}/reject', [AdminFlashSaleController::class, 'rejectProduct'])->name('products.reject');
        Route::get('/products/{flashSaleProduct}/edit', [AdminFlashSaleController::class, 'editProduct'])->name('products.edit');
        Route::put('/products/{flashSaleProduct}', [AdminFlashSaleController::class, 'updateProduct'])->name('products.update');
        Route::delete('/products/{flashSaleProduct}', [AdminFlashSaleController::class, 'destroyProduct'])->name('products.destroy');
    });

    // Homepage Sections (dynamic sections → categories on homepage)
    Route::prefix('homepage-sections')->name('homepage-sections.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\AdminHomepageSectionController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\Admin\AdminHomepageSectionController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\Admin\AdminHomepageSectionController::class, 'store'])->name('store');
        Route::get('/product-search', [\App\Http\Controllers\Admin\AdminHomepageSectionController::class, 'searchProducts'])->name('products.search');
        Route::get('/{homepageSection}/add-products', [\App\Http\Controllers\Admin\AdminHomepageSectionController::class, 'addProducts'])->name('add-products');
        Route::get('/{homepageSection}/edit', [\App\Http\Controllers\Admin\AdminHomepageSectionController::class, 'edit'])->name('edit');
        Route::put('/{homepageSection}', [\App\Http\Controllers\Admin\AdminHomepageSectionController::class, 'update'])->name('update');
        Route::delete('/{homepageSection}', [\App\Http\Controllers\Admin\AdminHomepageSectionController::class, 'destroy'])->name('destroy');
        Route::post('/{homepageSection}/products', [\App\Http\Controllers\Admin\AdminHomepageSectionController::class, 'addProduct'])->name('products.add');
        Route::delete('/{homepageSection}/products/{product}', [\App\Http\Controllers\Admin\AdminHomepageSectionController::class, 'removeProduct'])->name('products.remove');
        Route::post('/{homepageSection}/toggle-active', [\App\Http\Controllers\Admin\AdminHomepageSectionController::class, 'toggleActive'])->name('toggle-active');
    });

    // Sponsored Products Management
    Route::prefix('sponsored-products')->name('sponsored-products.')->group(function () {
        Route::get('/', [AdminSponsoredProductController::class, 'index'])->name('index');
        Route::get('/create', [AdminSponsoredProductController::class, 'create'])->name('create');
        Route::post('/', [AdminSponsoredProductController::class, 'store'])->name('store');
        Route::post('/{sponsoredProduct}/approve', [AdminSponsoredProductController::class, 'approve'])->name('approve');
        Route::post('/{sponsoredProduct}/reject', [AdminSponsoredProductController::class, 'reject'])->name('reject');
        Route::get('/{sponsoredProduct}', [AdminSponsoredProductController::class, 'show'])->name('show');
        Route::get('/{sponsoredProduct}/edit', [AdminSponsoredProductController::class, 'edit'])->name('edit');
        Route::put('/{sponsoredProduct}', [AdminSponsoredProductController::class, 'update'])->name('update');
        Route::delete('/{sponsoredProduct}', [AdminSponsoredProductController::class, 'destroy'])->name('destroy');
    });

    // Banner Slots & Approvals
    Route::prefix('banner-slots')->name('banner-slots.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\AdminBannerSlotController::class, 'index'])->name('index');
        Route::put('/{slot}', [\App\Http\Controllers\Admin\AdminBannerSlotController::class, 'updateSlot'])->name('update');
        Route::post('/{slot}/pricing', [\App\Http\Controllers\Admin\AdminBannerSlotController::class, 'storePricing'])->name('pricing.store');
    });
    Route::put('/banner-slot-pricings/{pricing}', [\App\Http\Controllers\Admin\AdminBannerSlotController::class, 'updatePricing'])->name('banner-slots.pricing.update');
    Route::delete('/banner-slot-pricings/{pricing}', [\App\Http\Controllers\Admin\AdminBannerSlotController::class, 'destroyPricing'])->name('banner-slots.pricing.destroy');

    Route::prefix('banner-approvals')->name('banner-approvals.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\AdminVendorBannerController::class, 'index'])->name('index');
        Route::post('/{banner}/approve', [\App\Http\Controllers\Admin\AdminVendorBannerController::class, 'approve'])->name('approve');
        Route::post('/{banner}/reject', [\App\Http\Controllers\Admin\AdminVendorBannerController::class, 'reject'])->name('reject');
        Route::put('/{banner}', [\App\Http\Controllers\Admin\AdminVendorBannerController::class, 'update'])->name('update');
        Route::delete('/{banner}', [\App\Http\Controllers\Admin\AdminVendorBannerController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('admin-banners')->name('admin-banners.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\AdminBannerController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\Admin\AdminBannerController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\Admin\AdminBannerController::class, 'store'])->name('store');
        Route::get('/{banner}/edit', [\App\Http\Controllers\Admin\AdminBannerController::class, 'editBanner'])->name('edit');
        Route::put('/{banner}', [\App\Http\Controllers\Admin\AdminBannerController::class, 'updateBanner'])->name('update');
        Route::post('/{banner}/activate', [\App\Http\Controllers\Admin\AdminBannerController::class, 'activate'])->name('activate');
        Route::post('/{banner}/deactivate', [\App\Http\Controllers\Admin\AdminBannerController::class, 'deactivate'])->name('deactivate');
        Route::delete('/{banner}', [\App\Http\Controllers\Admin\AdminBannerController::class, 'destroy'])->name('destroy');
    });
    Route::get('/banner-customizer', [\App\Http\Controllers\Admin\AdminBannerController::class, 'customizer'])->name('banner-customizer.index');
    Route::post('/banner-customizer/save', [\App\Http\Controllers\Admin\AdminBannerController::class, 'saveCustomizer'])->name('banner-customizer.save');

    // Orders Management
    Route::prefix('orders')->name('orders.')->group(function () {
        Route::get('/', [AdminOrderController::class, 'index'])->name('index');
        Route::get('/{order}', [AdminOrderController::class, 'show'])->name('show');
        Route::post('/{order}/update-status', [AdminOrderController::class, 'updateStatus'])->name('update-status');
    });

    // Disputes & Refunds Management
    Route::prefix('disputes')->name('disputes.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\AdminDisputeController::class, 'index'])->name('index');
        Route::get('/disputes/{dispute}', [\App\Http\Controllers\Admin\AdminDisputeController::class, 'showDispute'])->name('show-dispute');
        Route::post('/disputes/{dispute}/resolve', [\App\Http\Controllers\Admin\AdminDisputeController::class, 'resolveDispute'])->name('resolve-dispute');
        Route::get('/returns/{return}', [\App\Http\Controllers\Admin\AdminDisputeController::class, 'showReturn'])->name('show-return');
        Route::post('/returns/{return}/resolve', [\App\Http\Controllers\Admin\AdminDisputeController::class, 'resolveReturn'])->name('resolve-return');
    });

    // Coupons Management
    Route::prefix('coupons')->name('coupons.')->group(function () {
        Route::get('/', [AdminCouponController::class, 'index'])->name('index');
        Route::get('/create', [AdminCouponController::class, 'create'])->name('create');
        Route::post('/', [AdminCouponController::class, 'store'])->name('store');
        Route::get('/{coupon}', [AdminCouponController::class, 'show'])->name('show');
        Route::put('/{coupon}', [AdminCouponController::class, 'update'])->name('update');
        Route::delete('/{coupon}', [AdminCouponController::class, 'destroy'])->name('destroy');
    });

    // Reports & Analytics
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/sales', [AdminReportController::class, 'sales'])->name('sales');
        Route::get('/vendors', [AdminReportController::class, 'vendors'])->name('vendors');
        Route::get('/products', [AdminReportController::class, 'products'])->name('products');
        Route::get('/buyers', [AdminReportController::class, 'buyers'])->name('buyers');
        Route::post('/export', [AdminReportController::class, 'export'])->name('export');
    });

    // Settings
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [AdminSettingController::class, 'index'])->name('index');
        Route::get('/shipping', [\App\Http\Controllers\Admin\AdminShippingController::class, 'index'])->name('shipping');
        Route::post('/shipping', [\App\Http\Controllers\Admin\AdminShippingController::class, 'update'])->name('shipping.update');
        Route::post('/platform', [AdminSettingController::class, 'updatePlatform'])->name('platform');
        Route::post('/payment', [AdminSettingController::class, 'updatePayment'])->name('payment');
        Route::post('/tax-shipping', [AdminSettingController::class, 'updateTaxShipping'])->name('tax-shipping');
        Route::post('/features', [AdminSettingController::class, 'updateFeatures'])->name('features');
        Route::post('/security', [AdminSettingController::class, 'updateSecurity'])->name('security');
        Route::post('/sku', [AdminSettingController::class, 'updateSku'])->name('sku');
        Route::post('/sponsored-product-pricing', [AdminSettingController::class, 'updateSponsoredProductPricing'])->name('sponsored-product-pricing');
        Route::post('/jobs', [AdminSettingController::class, 'updateJobs'])->name('jobs');
        Route::match(['post', 'put'], '/subscription', [AdminSettingController::class, 'updateSubscription'])->name('subscription');
    });

    // Image Settings
    Route::prefix('image-settings')->name('image-settings.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\AdminImageSettingController::class, 'index'])->name('index');
        Route::post('/update', [\App\Http\Controllers\Admin\AdminImageSettingController::class, 'update'])->name('update');
    });

    // Promotion Pricing
    Route::prefix('promotion-pricing')->name('promotion-pricing.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\AdminPromotionPricingController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\Admin\AdminPromotionPricingController::class, 'store'])->name('store');
        Route::put('/{id}', [\App\Http\Controllers\Admin\AdminPromotionPricingController::class, 'update'])->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\Admin\AdminPromotionPricingController::class, 'destroy'])->name('destroy');
    });

    // Order Verification
    Route::prefix('orders')->name('orders.')->group(function () {
        Route::get('/verification', [\App\Http\Controllers\Admin\AdminOrderVerificationController::class, 'index'])->name('verification.index');
        Route::get('/verification/{orderId}', [\App\Http\Controllers\Admin\AdminOrderVerificationController::class, 'show'])->name('verification.show');
        Route::post('/verification/{orderId}/verify', [\App\Http\Controllers\Admin\AdminOrderVerificationController::class, 'verify'])->name('verification.verify');
    });


    // Jobs Management
    Route::prefix('jobs')->name('jobs.')->group(function () {
        Route::get('/', [AdminJobController::class, 'index'])->name('index');
        Route::get('/{vendorJob}', [AdminJobController::class, 'show'])->name('show');
        Route::get('/{vendorJob}/edit', [AdminJobController::class, 'edit'])->name('edit');
        Route::put('/{vendorJob}', [AdminJobController::class, 'update'])->name('update');
        Route::delete('/{vendorJob}', [AdminJobController::class, 'destroy'])->name('destroy');
        Route::post('/{vendorJob}/approve', [AdminJobController::class, 'approve'])->name('approve');
        Route::post('/{vendorJob}/reject', [AdminJobController::class, 'reject'])->name('reject');
        Route::get('/settings', [AdminJobController::class, 'settings'])->name('settings');
        Route::post('/settings', [AdminJobController::class, 'updateSettings'])->name('settings.update');
    });

    // Notifications
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [AdminNotificationController::class, 'index'])->name('index');
        Route::post('/{notification}/mark-read', [AdminNotificationController::class, 'markAsRead'])->name('mark-read');
        Route::post('/mark-all-read', [AdminNotificationController::class, 'markAllAsRead'])->name('mark-all-read');
    });

    // Payout Requests
    Route::prefix('payouts')->name('payouts.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\AdminPayoutController::class, 'index'])->name('index');
        Route::get('/{vendorPayoutRequest}', [\App\Http\Controllers\Admin\AdminPayoutController::class, 'show'])->name('show');
        Route::post('/{vendorPayoutRequest}/approve', [\App\Http\Controllers\Admin\AdminPayoutController::class, 'approve'])->name('approve');
        Route::post('/{vendorPayoutRequest}/complete', [\App\Http\Controllers\Admin\AdminPayoutController::class, 'complete'])->name('complete');
        Route::post('/{vendorPayoutRequest}/reject', [\App\Http\Controllers\Admin\AdminPayoutController::class, 'reject'])->name('reject');
    });

    // KYC Management
    Route::prefix('kyc')->name('kyc.')->group(function () {
        // Vendor KYC
        Route::prefix('vendors')->name('vendors.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\AdminVendorKycController::class, 'index'])->name('index');
            Route::get('/{vendor}', [\App\Http\Controllers\Admin\AdminVendorKycController::class, 'show'])->name('show');
            Route::post('/{vendor}/approve', [\App\Http\Controllers\Admin\AdminVendorKycController::class, 'approve'])->name('approve');
            Route::post('/{vendor}/reject', [\App\Http\Controllers\Admin\AdminVendorKycController::class, 'reject'])->name('reject');
        });

        // Logistics KYC
        Route::prefix('logistics')->name('logistics.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\AdminLogisticsKycController::class, 'index'])->name('index');
            Route::get('/{logisticsUser}', [\App\Http\Controllers\Admin\AdminLogisticsKycController::class, 'show'])->name('show');
            Route::post('/{logisticsUser}/approve', [\App\Http\Controllers\Admin\AdminLogisticsKycController::class, 'approve'])->name('approve');
            Route::post('/{logisticsUser}/reject', [\App\Http\Controllers\Admin\AdminLogisticsKycController::class, 'reject'])->name('reject');
        });
    });
});

