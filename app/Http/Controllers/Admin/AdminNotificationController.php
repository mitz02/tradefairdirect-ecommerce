<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminNotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $query = AdminNotification::where('admin_id', auth('admin')->id())
            ->orWhereNull('admin_id'); // Global notifications

        if ($request->has('read_status') && $request->read_status !== '') {
            $query->where('is_read', $request->read_status === 'read');
        }

        $notifications = $query->latest()->paginate(15);

        return Inertia::render('admin/notifications/Index', [
            'notifications' => $notifications,
            'filters' => $request->only(['read_status']),
        ]);
    }

    public function markAsRead(AdminNotification $notification)
    {
        if ($notification->admin_id && $notification->admin_id !== auth('admin')->id()) {
            abort(403);
        }

        $notification->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return back()->with('success', 'Notification marked as read.');
    }

    public function markAllAsRead()
    {
        AdminNotification::where('admin_id', auth('admin')->id())
            ->orWhereNull('admin_id')
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return back()->with('success', 'All notifications marked as read.');
    }
}
