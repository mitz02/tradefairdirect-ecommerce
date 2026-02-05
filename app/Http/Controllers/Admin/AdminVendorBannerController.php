<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VendorBanner;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminVendorBannerController extends Controller
{
    public function index(): Response
    {
        try {
            $now = now();
            // Admin sees vendor-created, paid banners that are pending approval (so they can approve/reject)
            // Include payment_status check case-insensitively and allow transaction_id as proof of payment
            $banners = VendorBanner::with(['vendor', 'product', 'bannerSlot'])
                ->whereNotNull('vendor_id')
                ->where(function ($q) {
                    $q->whereRaw('LOWER(COALESCE(payment_status, "")) = ?', ['paid'])
                        ->orWhereNotNull('transaction_id');
                })
                ->where('status', 'pending')
                ->where(function ($q) use ($now) {
                    $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
                })
                ->latest()
                ->paginate(15);

            return Inertia::render('admin/banner-approvals/Index', [
                'banners' => $banners,
            ]);
        } catch (\Exception $e) {
            // Handle case where tables don't exist
            if (!\Illuminate\Support\Facades\Schema::hasTable('vendor_banners')) {
                return Inertia::render('admin/banner-approvals/Index', [
                    'banners' => ['data' => []],
                    'error' => 'Vendor banners table is missing. Please run: php artisan migrate',
                ]);
            }
            throw $e;
        }
    }

    public function approve(Request $request, VendorBanner $banner)
    {
        // Only approve if payment is confirmed - check multiple possible values
        $paymentStatus = strtolower(trim($banner->payment_status ?? ''));
        
        // Allow approval if payment is 'paid' or if there's a transaction_id (payment was made)
        $isPaid = ($paymentStatus === 'paid') || !empty($banner->transaction_id);
        
        if (!$isPaid) {
            return back()->withErrors(['error' => 'Cannot approve banner. Payment not confirmed.']);
        }

        // Copy customizer config from vendor settings to banner settings if it exists (null-safe if vendor missing)
        $vendor = $banner->vendor;
        $vendorSettings = $vendor ? ($vendor->settings ?? []) : [];
        $customizerConfig = $vendorSettings['hero_banner_config'] ?? null;
        
        $bannerSettings = $banner->settings ?? [];
        if ($customizerConfig && is_array($customizerConfig)) {
            $bannerSettings['hero_banner_config'] = $customizerConfig;
        }

        // Timing starts when admin approves: starts_at = now, ends_at = now + duration_days
        $durationDays = (int) ($banner->duration_days ?? 30);
        $startsAt = now();
        $endsAt = now()->addDays($durationDays);

        $banner->update([
            'status' => 'approved',
            'payment_status' => 'paid',
            'admin_note' => $request->input('admin_note'),
            'settings' => $bannerSettings,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ]);

        return back()->with('success', 'Banner approved and activated. It will display in its slot until ' . $endsAt->format('M j, Y') . '. After that it will auto-deactivate until the vendor pays to reactivate.');
    }

    public function reject(Request $request, VendorBanner $banner)
    {
        $validated = $request->validate([
            'admin_note' => 'required|string|max:1000',
        ]);

        // Refund payment to vendor wallet if payment was made
        $paymentStatus = strtolower(trim($banner->payment_status ?? ''));
        $wasPaid = ($paymentStatus === 'paid');
        $shouldRefund = $wasPaid && $banner->price > 0;
        
        if ($shouldRefund) {
            $vendor = $banner->vendor;
            if ($vendor) {
                // Refund amount back to vendor wallet
                $refundAmount = $banner->price;
                $currentBalance = (float) ($vendor->wallet_balance ?? 0);
                $newBalance = $currentBalance + $refundAmount;
                
                $vendor->update([
                    'wallet_balance' => $newBalance,
                ]);

                // Log the refund transaction
                \Log::info('Banner payment refunded to vendor wallet', [
                    'banner_id' => $banner->id,
                    'vendor_id' => $vendor->id,
                    'refund_amount' => $refundAmount,
                    'transaction_id' => $banner->transaction_id,
                    'previous_balance' => $currentBalance,
                    'new_balance' => $newBalance,
                ]);
            }
        }

        $banner->update([
            'status' => 'rejected',
            'payment_status' => $shouldRefund ? 'refunded' : $banner->payment_status,
            'admin_note' => $validated['admin_note'],
        ]);

        $refundMessage = $shouldRefund ? ' Payment has been refunded to vendor wallet.' : '';
        
        return back()->with('success', 'Banner rejected.' . $refundMessage);
    }

    public function update(Request $request, VendorBanner $banner)
    {
        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'discount' => 'nullable|string|max:255',
            'brand' => 'nullable|string|max:255',
            'button_text' => 'nullable|string|max:100',
            'button_link' => 'nullable|string|max:500',
            'desktop_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'mobile_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'admin_note' => 'nullable|string|max:1000',
        ]);

        $updateData = [];
        
        // Update text fields
        if (isset($validated['title'])) $updateData['title'] = $validated['title'];
        if (isset($validated['subtitle'])) $updateData['subtitle'] = $validated['subtitle'];
        if (isset($validated['discount'])) $updateData['discount'] = $validated['discount'];
        if (isset($validated['brand'])) $updateData['brand'] = $validated['brand'];
        if (isset($validated['button_text'])) $updateData['button_text'] = $validated['button_text'];
        if (isset($validated['button_link'])) $updateData['button_link'] = $validated['button_link'];
        if (isset($validated['admin_note'])) $updateData['admin_note'] = $validated['admin_note'];

        // Handle image uploads
        if ($request->hasFile('desktop_image')) {
            // Delete old image
            if ($banner->desktop_image) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($banner->desktop_image);
            }
            $updateData['desktop_image'] = $request->file('desktop_image')->store('vendor-banners', 'public');
        }

        if ($request->hasFile('mobile_image')) {
            // Delete old image
            if ($banner->mobile_image) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($banner->mobile_image);
            }
            $updateData['mobile_image'] = $request->file('mobile_image')->store('vendor-banners', 'public');
        }

        // If banner was rejected, change status back to pending when admin edits it
        if ($banner->status === 'rejected') {
            $updateData['status'] = 'pending';
        }

        $banner->update($updateData);

        return back()->with('success', 'Banner updated successfully.');
    }

    public function destroy(VendorBanner $banner)
    {
        // Refund payment to vendor wallet if payment was made and not already refunded
        $paymentStatus = strtolower(trim($banner->payment_status ?? ''));
        $wasPaid = ($paymentStatus === 'paid');
        $shouldRefund = $wasPaid && $banner->price > 0;
        
        if ($shouldRefund) {
            $vendor = $banner->vendor;
            if ($vendor) {
                $currentBalance = (float) ($vendor->wallet_balance ?? 0);
                $refundAmount = $banner->price;
                $newBalance = $currentBalance + $refundAmount;
                
                $vendor->update([
                    'wallet_balance' => $newBalance,
                ]);

                \Log::info('Banner payment refunded to vendor wallet (deleted by admin)', [
                    'banner_id' => $banner->id,
                    'vendor_id' => $vendor->id,
                    'refund_amount' => $refundAmount,
                    'transaction_id' => $banner->transaction_id,
                    'previous_balance' => $currentBalance,
                    'new_balance' => $newBalance,
                ]);
            }
        }

        // Delete images
        if ($banner->desktop_image) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($banner->desktop_image);
        }
        if ($banner->mobile_image) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($banner->mobile_image);
        }

        $banner->delete();

        $refundMessage = $shouldRefund ? ' Payment has been refunded to vendor wallet.' : '';
        return back()->with('success', 'Banner deleted.' . $refundMessage);
    }
}

