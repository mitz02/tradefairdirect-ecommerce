<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $vendor = null;
        $buyer = null;
        $logistics = null;
        
        if ($user) {
            $vendor = $user->vendor;
            $buyer = $user->buyer;
            $logistics = $user->logisticsUser;
            
            // Format vendor logo path if exists
            if ($vendor && $vendor->store_logo) {
                $logoPath = $vendor->store_logo;
                if (!str_starts_with($logoPath, 'http') && !str_starts_with($logoPath, '/')) {
                    $vendor->store_logo = '/storage/' . $logoPath;
                }
            }
        }
        
        // Get vendor notifications count and recent notifications if vendor exists
        $vendorNotificationCount = 0;
        $recentNotifications = [];
        if ($vendor && $user) {
            // vendor_id in vendor_notifications references users.id
            $vendorNotificationCount = \App\Models\VendorNotification::where('vendor_id', $user->id)
                ->where('is_read', false)
                ->count();
            
            // Get recent notifications (last 5) for dropdown
            $recentNotifications = \App\Models\VendorNotification::where('vendor_id', $user->id)
                ->latest()
                ->limit(5)
                ->get()
                ->map(function ($notification) {
                    return [
                        'id' => $notification->id,
                        'type' => $notification->type,
                        'title' => $notification->title,
                        'message' => $notification->message,
                        'data' => $notification->data,
                        'is_read' => $notification->is_read,
                        'created_at' => $notification->created_at,
                    ];
                });
        }

        // Get subscription requirement setting - default to false to hide menu when disabled
        $subscriptionRequired = \App\Models\AdminSetting::getValue('admin_settings_features', [
            'enable_vendor_subscriptions' => false
        ])['enable_vendor_subscriptions'] ?? false;

        // Get admin notifications count and recent notifications if admin exists
        $adminUser = $request->user('admin');
        $adminNotificationCount = 0;
        $adminRecentNotifications = [];
        if ($adminUser) {
            $adminId = $adminUser->id;
            // Get unread notifications for this admin or global (admin_id is null)
            $adminNotificationCount = \App\Models\AdminNotification::where(function($query) use ($adminId) {
                $query->where('admin_id', $adminId)
                      ->orWhereNull('admin_id');
            })->where('is_read', false)->count();
            
            // Get recent notifications (last 5) for dropdown
            $adminRecentNotifications = \App\Models\AdminNotification::where(function($query) use ($adminId) {
                $query->where('admin_id', $adminId)
                      ->orWhereNull('admin_id');
            })->latest()->limit(5)->get()->map(function ($notification) {
                return [
                    'id' => $notification->id,
                    'type' => $notification->type,
                    'title' => $notification->title,
                    'message' => $notification->message,
                    'link' => $notification->link,
                    'is_read' => $notification->is_read,
                    'created_at' => $notification->created_at,
                ];
            });
        }

        return [
            ...parent::share($request),
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
                'info' => $request->session()->get('info'),
            ],
            'auth' => [
                'user' => $user,
                'vendor' => $vendor,
                'buyer' => $buyer,
                'logistics' => $logistics,
            ],
            'googleClientId' => config('services.google.client_id'),
            'admin' => [
                'user' => $adminUser,
            ],
            'vendorNotifications' => [
                'unreadCount' => $vendorNotificationCount,
                'recent' => $recentNotifications,
            ],
            'adminNotifications' => [
                'unreadCount' => $adminNotificationCount,
                'recent' => $adminRecentNotifications,
            ],
            'settings' => [
                'subscriptionRequired' => $subscriptionRequired,
            ],
        ];
    }
}
