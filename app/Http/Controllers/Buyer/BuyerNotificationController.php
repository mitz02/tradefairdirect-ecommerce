<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerNotification;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BuyerNotificationController extends Controller
{
    /**
     * Display a listing of notifications
     */
    public function index(Request $request)
    {
        $buyer = auth()->user();
        
        if ($request->wantsJson()) {
            $limit = (int) $request->get('limit', 10);
            $notifications = $buyer->buyerNotifications()
                ->latest()
                ->limit($limit)
                ->get()
                ->map(fn ($n) => [
                    'id' => $n->id,
                    'title' => $n->title,
                    'message' => $n->message,
                    'link' => $n->action_url,
                    'created_at' => $n->created_at?->toISOString(),
                    'is_read' => $n->is_read,
                ]);
            $unreadCount = $buyer->buyerNotifications()->where('is_read', false)->count();
            return response()->json(['notifications' => $notifications, 'unreadCount' => $unreadCount]);
        }
        
        $notifications = $buyer->buyerNotifications()
            ->latest()
            ->paginate(20);

        return Inertia::render('buyer/notifications/Index', [
            'notifications' => $notifications,
        ]);
    }

    /**
     * Mark notification as read
     */
    public function markAsRead($notification)
    {
        $buyer = auth()->user();
        $buyerNotification = BuyerNotification::findOrFail($notification);

        if ($buyerNotification->buyer_id !== $buyer->id) {
            abort(403);
        }

        $buyerNotification->update([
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
        $buyer = auth()->user();

        $buyer->buyerNotifications()
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return back()->with('success', 'All notifications marked as read.');
    }
}
