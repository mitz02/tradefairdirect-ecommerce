<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Logistics\LogisticsUser;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminLogisticsController extends Controller
{
    public function index(Request $request): Response
    {
        $query = LogisticsUser::with('user');

        // Search
        if ($request->has('search') && $request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('phone', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%')
                  ->orWhereHas('user', function ($userQuery) use ($request) {
                      $userQuery->where('name', 'like', '%' . $request->search . '%');
                  });
            });
        }

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        $logistics = $query->latest()->paginate(15);

        // Statistics
        $stats = [
            'total' => LogisticsUser::count(),
            'approved' => LogisticsUser::where('status', 'approved')->count(),
            'pending' => LogisticsUser::where('status', 'pending')->count(),
            'rejected' => LogisticsUser::where('status', 'rejected')->count(),
            'suspended' => LogisticsUser::where('status', 'suspended')->count(),
            'total_orders' => \App\Models\Logistics\LogisticsOrder::where('status', 'completed')->count(),
            'total_earnings' => (float) \App\Models\Logistics\LogisticsOrder::where('status', 'completed')->sum('logistics_earnings'),
        ];

        return Inertia::render('admin/logistics/Index', [
            'logistics' => $logistics,
            'stats' => $stats,
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function show(LogisticsUser $logisticsUser): Response
    {
        $logisticsUser->load([
            'user',
            'vehicles',
            'orders' => function ($q) {
                $q->latest()->take(10);
            },
            'ratings' => function ($q) {
                $q->latest()->take(10);
            },
        ]);

        // Ensure numeric values are properly formatted
        $logisticsUser->average_rating = $logisticsUser->average_rating !== null ? (float) $logisticsUser->average_rating : 0;
        $logisticsUser->success_rate = $logisticsUser->success_rate !== null ? (float) $logisticsUser->success_rate : 0;
        $logisticsUser->wallet_balance = $logisticsUser->wallet_balance !== null ? (float) $logisticsUser->wallet_balance : 0;
        $logisticsUser->total_deliveries = $logisticsUser->total_deliveries ?? 0;
        $logisticsUser->completed_deliveries = $logisticsUser->completed_deliveries ?? 0;

        return Inertia::render('admin/logistics/Show', [
            'logisticsUser' => $logisticsUser,
        ]);
    }

    public function approve(LogisticsUser $logisticsUser)
    {
        $logisticsUser->update([
            'status' => 'approved',
            'approved_at' => now(),
            'approved_by' => auth('admin')->id(),
        ]);

        return back()->with('success', 'Logistics user approved successfully.');
    }

    public function reject(LogisticsUser $logisticsUser, Request $request)
    {
        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $logisticsUser->update([
            'status' => 'rejected',
            'admin_notes' => $validated['reason'] ?? null,
        ]);

        return back()->with('success', 'Logistics user rejected.');
    }

    public function suspend(LogisticsUser $logisticsUser, Request $request)
    {
        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $logisticsUser->update([
            'status' => 'suspended',
            'admin_notes' => $validated['reason'] ?? null,
        ]);

        return back()->with('success', 'Logistics user suspended successfully.');
    }

    public function activate(LogisticsUser $logisticsUser)
    {
        $logisticsUser->update([
            'status' => 'approved',
        ]);

        return back()->with('success', 'Logistics user activated successfully.');
    }
}
