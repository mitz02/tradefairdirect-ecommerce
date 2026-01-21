<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FlashSale;
use App\Models\FlashSaleProduct;
use App\Models\VendorProduct;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class AdminFlashSaleController extends Controller
{
    /**
     * Show the flash sale settings page (edit page)
     */
    public function edit(): Response
    {
        $flashSale = FlashSale::getInstance();
        
        // Get all flash sale products (pending, approved, and rejected) - exclude expired
        $flashSaleProducts = FlashSaleProduct::with(['product.vendor', 'flashSale', 'approvedBy'])
            ->where('flash_sale_id', $flashSale->id)
            ->where('end_time', '>', now()) // Exclude expired flash sales
            ->latest()
            ->paginate(20);
        
        return Inertia::render('admin/flash-sales/Edit', [
            'flashSale' => $flashSale,
            'flashSaleProducts' => $flashSaleProducts,
        ]);
    }

    /**
     * Update the flash sale (title and status)
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'status' => 'required|in:pending,approved,active,expired,rejected,paused',
        ]);

        $flashSale = FlashSale::getInstance();
        
        $flashSale->update([
            'title' => $validated['title'],
            'status' => $validated['status'],
        ]);

        return back()->with('success', 'Flash sale updated successfully.');
    }

    /**
     * Approve a flash sale product
     */
    public function approveProduct(Request $request, FlashSaleProduct $flashSaleProduct)
    {
        // Load relationships
        $flashSaleProduct->load(['product.vendor', 'product.variations']);
        
        if ($flashSaleProduct->approval_status !== 'pending') {
            return back()->withErrors(['status' => 'Only pending flash sale products can be approved.']);
        }

        // Check if product still exists and is approved
        if (!$flashSaleProduct->product || $flashSaleProduct->product->approval_status !== 'approved') {
            return back()->withErrors(['product' => 'Product must be approved before flash sale product can be approved.']);
        }

        // Check stock availability (handle variable products)
        $availableStock = 0;
        if ($flashSaleProduct->product->type === 'variable') {
            $availableStock = $flashSaleProduct->product->variations()
                ->where('status', 'active')
                ->sum('stock_quantity');
        } else {
            $availableStock = $flashSaleProduct->product->stock_quantity ?? 0;
        }

        if ($flashSaleProduct->quantity_allocated > $availableStock) {
            return back()->withErrors(['stock' => "Quantity allocated ({$flashSaleProduct->quantity_allocated}) cannot exceed available stock ({$availableStock})."]);
        }

        $admin = auth('admin')->user();

        $flashSaleProduct->update([
            'approval_status' => 'approved',
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);

        // Create notification for vendor
        $vendor = $flashSaleProduct->product->vendor;
        if ($vendor && $vendor->user_id) {
            \App\Models\VendorNotification::create([
                'vendor_id' => $vendor->user_id,
                'type' => 'flash_sale_product_approved',
                'title' => 'Flash Sale Product Approved',
                'message' => "Your flash sale product '{$flashSaleProduct->product->name}' has been approved.",
                'data' => [
                    'flash_sale_product_id' => $flashSaleProduct->id,
                    'product_id' => $flashSaleProduct->product_id,
                ],
                'is_read' => false,
            ]);

            // Send email notification to vendor
            if ($vendor->user && $vendor->user->email) {
                try {
                    $flashSaleUrl = url("/vendor/flash-sales/{$flashSaleProduct->id}");
                    $startTime = $flashSaleProduct->start_time 
                        ? (\Carbon\Carbon::parse($flashSaleProduct->start_time)->format('F j, Y g:i A'))
                        : 'N/A';
                    $endTime = $flashSaleProduct->end_time 
                        ? (\Carbon\Carbon::parse($flashSaleProduct->end_time)->format('F j, Y g:i A'))
                        : 'N/A';

                    Mail::send('emails.vendor.flash-sale-approved', [
                        'vendor' => $vendor,
                        'product' => $flashSaleProduct->product,
                        'flashSale' => $flashSaleProduct,
                        'startTime' => $startTime,
                        'endTime' => $endTime,
                        'flashSaleUrl' => $flashSaleUrl,
                    ], function ($mail) use ($vendor) {
                        $mail->to($vendor->user->email)
                            ->subject('Flash Sale Product Approved - ' . config('app.name'));
                    });

                    Log::info('Flash sale approval email sent to vendor', [
                        'vendor_id' => $vendor->id,
                        'vendor_email' => $vendor->user->email,
                        'flash_sale_product_id' => $flashSaleProduct->id,
                    ]);
                } catch (\Exception $e) {
                    Log::error('Failed to send flash sale approval email to vendor: ' . $e->getMessage(), [
                        'vendor_id' => $vendor->id,
                        'vendor_email' => $vendor->user->email ?? 'N/A',
                        'flash_sale_product_id' => $flashSaleProduct->id,
                    ]);
                }
            }
        }

        return back()->with('success', 'Flash sale product approved successfully. Vendor has been notified via email.');
    }

    /**
     * Reject a flash sale product
     */
    public function rejectProduct(Request $request, FlashSaleProduct $flashSaleProduct)
    {
        // Load relationships
        $flashSaleProduct->load(['product.vendor', 'product.variations']);
        
        if ($flashSaleProduct->approval_status !== 'pending') {
            return back()->withErrors(['status' => 'Only pending flash sale products can be rejected.']);
        }

        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        $flashSaleProduct->update([
            'approval_status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        // Create notification for vendor
        $vendor = $flashSaleProduct->product->vendor;
        if ($vendor && $vendor->user_id) {
            \App\Models\VendorNotification::create([
                'vendor_id' => $vendor->user_id,
                'type' => 'flash_sale_product_rejected',
                'title' => 'Flash Sale Product Rejected',
                'message' => "Your flash sale product '{$flashSaleProduct->product->name}' has been rejected. Reason: {$validated['rejection_reason']}",
                'data' => [
                    'flash_sale_product_id' => $flashSaleProduct->id,
                    'product_id' => $flashSaleProduct->product_id,
                    'rejection_reason' => $validated['rejection_reason'],
                ],
                'is_read' => false,
            ]);

            // Send email notification to vendor
            if ($vendor->user && $vendor->user->email) {
                try {
                    $flashSaleUrl = url("/vendor/flash-sales/{$flashSaleProduct->id}");

                    Mail::send('emails.vendor.flash-sale-rejected', [
                        'vendor' => $vendor,
                        'product' => $flashSaleProduct->product,
                        'flashSale' => $flashSaleProduct,
                        'rejectionReason' => $validated['rejection_reason'],
                        'flashSaleUrl' => $flashSaleUrl,
                    ], function ($mail) use ($vendor) {
                        $mail->to($vendor->user->email)
                            ->subject('Flash Sale Product Rejected - ' . config('app.name'));
                    });

                    Log::info('Flash sale rejection email sent to vendor', [
                        'vendor_id' => $vendor->id,
                        'vendor_email' => $vendor->user->email,
                        'flash_sale_product_id' => $flashSaleProduct->id,
                    ]);
                } catch (\Exception $e) {
                    Log::error('Failed to send flash sale rejection email to vendor: ' . $e->getMessage(), [
                        'vendor_id' => $vendor->id,
                        'vendor_email' => $vendor->user->email ?? 'N/A',
                        'flash_sale_product_id' => $flashSaleProduct->id,
                    ]);
                }
            }
        }

        return back()->with('success', 'Flash sale product rejected successfully. Vendor has been notified via email.');
    }

    /**
     * Show edit form for a flash sale product
     */
    public function editProduct(FlashSaleProduct $flashSaleProduct): Response
    {
        $flashSaleProduct->load(['product.vendor', 'product.variations', 'flashSale', 'approvedBy']);
        
        // Get minimum discount percentage from admin settings
        $adminJobSettings = \App\Models\AdminJobSetting::getSettings();
        $minDiscountPercentage = $adminJobSettings->flash_sale_min_discount_percentage ?? 10;
        
        return Inertia::render('admin/flash-sales/EditProduct', [
            'flashSaleProduct' => $flashSaleProduct,
            'minDiscountPercentage' => $minDiscountPercentage,
        ]);
    }

    /**
     * Update a flash sale product
     */
    public function updateProduct(Request $request, FlashSaleProduct $flashSaleProduct)
    {
        $validated = $request->validate([
            'flash_sale_price' => 'required|numeric|min:0',
            'quantity_allocated' => 'required|integer|min:1',
            'start_time' => 'required|date',
            'end_time' => 'required|date|after:start_time',
        ]);

        $product = $flashSaleProduct->product;
        
        // Recalculate discount percentage
        $originalPrice = $product->type === 'variable' 
            ? $product->variations()->where('status', 'active')->min('sale_price') ?? $product->price
            : ($product->sale_price ?? $product->price);
        
        $discountPercentage = $originalPrice > 0 
            ? (($originalPrice - $validated['flash_sale_price']) / $originalPrice) * 100 
            : 0;

        // Get minimum discount percentage from admin settings
        $adminJobSettings = \App\Models\AdminJobSetting::getSettings();
        $minDiscountPercentage = $adminJobSettings->flash_sale_min_discount_percentage ?? 10;

        if ($discountPercentage < $minDiscountPercentage) {
            return back()->withErrors([
                'flash_sale_price' => "Discount must be at least {$minDiscountPercentage}%. Current discount: " . number_format($discountPercentage, 2) . "%"
            ]);
        }

        // Check stock availability
        $availableStock = $product->type === 'variable'
            ? $product->variations()->where('status', 'active')->sum('stock_quantity')
            : ($product->stock_quantity ?? 0);

        if ($validated['quantity_allocated'] > $availableStock) {
            return back()->withErrors([
                'quantity_allocated' => "Quantity allocated ({$validated['quantity_allocated']}) cannot exceed available stock ({$availableStock})"
            ]);
        }

        $flashSaleProduct->update([
            'flash_sale_price' => $validated['flash_sale_price'],
            'original_price' => $originalPrice,
            'discount_percentage' => round($discountPercentage, 2),
            'quantity_allocated' => $validated['quantity_allocated'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
        ]);

        return redirect()->route('admin.flash-sales.index')
            ->with('success', 'Flash sale product updated successfully.');
    }

    /**
     * Delete a flash sale product
     */
    public function destroyProduct(FlashSaleProduct $flashSaleProduct)
    {
        $flashSaleProduct->delete();

        return back()->with('success', 'Flash sale product deleted successfully.');
    }
}
