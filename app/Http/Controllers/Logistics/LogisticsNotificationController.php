<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\Controller;
use App\Models\Logistics\LogisticsNotification;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LogisticsNotificationController extends Controller
{
    /**
     * Display notifications list
     */
    public function index(Request $request): Response
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $query = $logisticsUser->notifications()
            ->with(['order'])
            ->latest();

        // Filter by read status
        if ($request->has('read') && $request->read !== null) {
            $query->where('is_read', $request->boolean('read'));
        }

        $notifications = $query->paginate(20);

        $unreadCount = $logisticsUser->notifications()
            ->where('is_read', false)
            ->count();

        return Inertia::render('logistics/notifications/Index', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'filters' => $request->only(['read']),
        ]);
    }

    /**
     * Mark notification as read
     */
    public function markAsRead($notification)
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $notification = LogisticsNotification::where('id', $notification)
            ->where('logistics_user_id', $logisticsUser->id)
            ->firstOrFail();

        $notification->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Mark all notifications as read
     */
    public function markAllAsRead()
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $logisticsUser->notifications()
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return back()->with('success', 'All notifications marked as read.');
    }
}
