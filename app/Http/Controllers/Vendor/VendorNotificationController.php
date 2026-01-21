<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorNotification;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VendorNotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        $limit = $request->get('limit', 20);
        
        if ($request->wantsJson()) {
            // Return JSON for dropdown
            // vendor_id in vendor_notifications references users.id
            $notifications = \App\Models\VendorNotification::where('vendor_id', $user->id)
                ->latest()
                ->limit($limit)
                ->get();
            
            return response()->json([
                'notifications' => $notifications,
                'unreadCount' => \App\Models\VendorNotification::where('vendor_id', $user->id)
                    ->where('is_read', false)
                    ->count(),
            ]);
        }
        
        // vendor_id in vendor_notifications references users.id
        $notifications = \App\Models\VendorNotification::where('vendor_id', $user->id)
            ->latest()
            ->paginate(20);

        return Inertia::render('vendor/messages/Notifications', [
            'notifications' => $notifications,
        ]);
    }

    public function markAsRead(VendorNotification $vendorNotification)
    {
        $user = auth()->user();
        
        // vendor_id in vendor_notifications references users.id
        if ($vendorNotification->vendor_id !== $user->id) {
            abort(403);
        }

        $vendorNotification->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        // Return JSON for AJAX requests (from navbar)
        if (request()->wantsJson() || request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'unreadCount' => \App\Models\VendorNotification::where('vendor_id', $user->id)
                    ->where('is_read', false)
                    ->count(),
            ]);
        }

        return back()->with('success', 'Notification marked as read.');
    }

    public function markAllAsRead()
    {
        $user = auth()->user();
        
        // vendor_id in vendor_notifications references users.id
        \App\Models\VendorNotification::where('vendor_id', $user->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return back()->with('success', 'All notifications marked as read.');
    }

    public function destroy(VendorNotification $vendorNotification)
    {
        $user = auth()->user();
        
        // vendor_id in vendor_notifications references users.id
        if ($vendorNotification->vendor_id !== $user->id) {
            abort(403);
        }

        $vendorNotification->delete();

        return back()->with('success', 'Notification deleted.');
    }
}

