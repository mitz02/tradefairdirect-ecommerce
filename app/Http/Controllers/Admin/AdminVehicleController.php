<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Logistics\LogisticsVehicle;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminVehicleController extends Controller
{
    /**
     * Approve a vehicle
     */
    public function approve(LogisticsVehicle $vehicle)
    {
        $vehicle->update([
            'status' => 'approved',
            'approved_at' => now(),
            'approved_by' => auth('admin')->id(),
        ]);

        return back()->with('success', 'Vehicle approved successfully.');
    }

    /**
     * Reject a vehicle
     */
    public function reject(Request $request, LogisticsVehicle $vehicle)
    {
        $validated = $request->validate([
            'rejection_reason' => 'nullable|string|max:500',
        ]);

        $vehicle->update([
            'status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason'] ?? null,
        ]);

        return back()->with('success', 'Vehicle rejected successfully.');
    }
}

