<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Buyer\BuyerJobApplication;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminBuyerController extends Controller
{
    public function index(Request $request): Response
    {
        $query = User::whereIn('role', ['buyer', 'customer']);

        // Search
        if ($request->has('search') && $request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%')
                  ->orWhere('phone', 'like', '%' . $request->search . '%');
            });
        }

        $buyers = $query->latest()->paginate(15);

        return Inertia::render('admin/buyers/Index', [
            'buyers' => $buyers,
            'filters' => $request->only(['search']),
        ]);
    }

    public function show(User $buyer): Response
    {
        $buyer->load([
            'buyerOrders' => function ($q) {
                $q->latest()->take(10);
            },
            'buyerJobApplications' => function ($q) {
                $q->latest()->take(10);
            },
            'buyerRatings' => function ($q) {
                $q->latest()->take(10);
            },
        ]);

        return Inertia::render('admin/buyers/Show', [
            'buyer' => $buyer,
        ]);
    }

    public function ban(User $buyer, Request $request)
    {
        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        // Add ban logic - you might want to add a 'banned_at' column or use a status field
        // For now, we'll use a simple approach
        $buyer->update([
            'role' => 'banned', // Or add a banned_at timestamp
        ]);

        return back()->with('success', 'Buyer banned successfully.');
    }

    public function unban(User $buyer)
    {
        $buyer->update([
            'role' => 'customer', // Restore to customer role
        ]);

        return back()->with('success', 'Buyer unbanned successfully.');
    }

    public function jobApplications(Request $request): Response
    {
        $query = \App\Models\Buyer\BuyerJobApplication::with(['buyer', 'job.vendor']);

        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        $applications = $query->latest()->paginate(15);

        return Inertia::render('admin/buyers/JobApplications', [
            'applications' => $applications,
            'filters' => $request->only(['status']),
        ]);
    }
}
