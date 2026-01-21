<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\Controller;
use App\Models\Logistics\LogisticsDispute;
use App\Models\Logistics\LogisticsOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class LogisticsDisputeController extends Controller
{
    /**
     * Display disputes list
     */
    public function index(Request $request): Response
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $query = $logisticsUser->disputes()
            ->with(['logisticsOrder.buyerOrder.buyer', 'raisedByUser'])
            ->latest();

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        $disputes = $query->paginate(15);

        return Inertia::render('logistics/disputes/Index', [
            'disputes' => $disputes,
            'filters' => $request->only(['status']),
        ]);
    }

    /**
     * Show dispute details
     */
    public function show($dispute): Response
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $dispute = LogisticsDispute::where('id', $dispute)
            ->where('logistics_user_id', $logisticsUser->id)
            ->with(['order', 'buyer', 'resolvedBy'])
            ->firstOrFail();

        return Inertia::render('logistics/disputes/Show', [
            'dispute' => $dispute,
        ]);
    }

    /**
     * Create new dispute
     */
    public function store(Request $request)
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $validated = $request->validate([
            'logistics_order_id' => 'required|exists:logistics_orders,id',
            'type' => 'required|string|in:delivery_failed,damaged_product,wrong_address,payment_issue,other',
            'description' => 'required|string|max:1000',
            'evidence_photos' => 'nullable|array|max:5',
            'evidence_photos.*' => 'file|mimes:jpg,jpeg,png|max:2048',
        ]);

        // Verify order belongs to logistics user
        $order = LogisticsOrder::where('id', $validated['logistics_order_id'])
            ->where('logistics_user_id', $logisticsUser->id)
            ->firstOrFail();

        try {
            // Upload evidence photos
            $evidencePaths = [];
            if ($request->hasFile('evidence_photos')) {
                foreach ($request->file('evidence_photos') as $photo) {
                    if ($photo && $photo->isValid()) {
                        $evidencePaths[] = $photo->store('logistics/disputes/evidence', 'public');
                    }
                }
            }

            $dispute = LogisticsDispute::create([
                'logistics_order_id' => $validated['logistics_order_id'],
                'logistics_user_id' => $logisticsUser->id,
                'buyer_id' => $order->buyerOrder->buyer_id,
                'type' => $validated['type'],
                'status' => 'open',
                'raised_by' => 'logistics',
                'description' => $validated['description'],
                'evidence_photos' => $evidencePaths,
            ]);

            return redirect()->route('logistics.disputes.show', $dispute->id)
                ->with('success', 'Dispute submitted successfully!');
        } catch (\Exception $e) {
            \Log::error('Dispute creation error: ' . $e->getMessage());
            return back()->withErrors([
                'error' => 'Failed to submit dispute. Please try again.',
            ])->withInput();
        }
    }
}
