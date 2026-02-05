<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerDispute;
use App\Models\VendorDisputeTicket;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VendorDisputeController extends Controller
{
    public function index(Request $request): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;

        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }

        // Vendor-created dispute tickets
        $ticketsQuery = $vendor->disputeTickets()
            ->with(['order', 'buyer', 'buyerOrder'])
            ->latest();

        if ($request->has('status') && $request->status) {
            $ticketsQuery->where('status', $request->status);
        }
        if ($request->has('priority') && $request->priority) {
            $ticketsQuery->where('priority', $request->priority);
        }
        $disputes = $ticketsQuery->paginate(15);

        // Buyer-initiated disputes (against this vendor's orders)
        $buyerDisputesQuery = BuyerDispute::where('vendor_id', $vendor->id)
            ->with(['buyer', 'order'])
            ->latest();

        if ($request->has('buyer_dispute_status') && $request->buyer_dispute_status) {
            $buyerDisputesQuery->where('status', $request->buyer_dispute_status);
        }
        $buyerDisputes = $buyerDisputesQuery->paginate(15, ['*'], 'buyer_disputes_page');

        return Inertia::render('vendor/orders/DisputesTickets', [
            'disputes' => [
                'data' => $disputes->items(),
                'links' => $disputes->linkCollection()->toArray(),
                'current_page' => $disputes->currentPage(),
                'last_page' => $disputes->lastPage(),
                'per_page' => $disputes->perPage(),
                'total' => $disputes->total(),
                'from' => $disputes->firstItem(),
                'to' => $disputes->lastItem(),
            ],
            'buyerDisputes' => [
                'data' => $buyerDisputes->items(),
                'links' => $buyerDisputes->linkCollection()->toArray(),
                'total' => $buyerDisputes->total(),
            ],
            'filters' => $request->only(['status', 'priority', 'buyer_dispute_status']),
        ]);
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        $validated = $request->validate([
            'order_id' => 'nullable|exists:vendor_orders,id',
            'buyer_order_id' => 'nullable|exists:buyer_orders,id',
            'subject' => 'required|string|max:255',
            'description' => 'required|string|max:2000',
            'priority' => 'required|in:low,medium,high,urgent',
        ]);

        $validated['vendor_id'] = $vendor->id;
        $validated['ticket_number'] = 'DT-' . strtoupper(uniqid());
        $validated['status'] = 'open';
        
        // Get buyer_id from buyer_order if provided
        if (isset($validated['buyer_order_id'])) {
            $buyerOrder = \App\Models\Buyer\BuyerOrder::find($validated['buyer_order_id']);
            if ($buyerOrder && $buyerOrder->vendor_id === $vendor->id) {
                $validated['buyer_id'] = $buyerOrder->buyer_id;
            }
        }

        $ticket = VendorDisputeTicket::create($validated);
        
        // Create notification for buyer if applicable
        if (isset($validated['buyer_id'])) {
            \App\Models\Buyer\BuyerNotification::create([
                'buyer_id' => $validated['buyer_id'],
                'type' => 'dispute_ticket',
                'title' => 'New Dispute Ticket',
                'message' => "A dispute ticket #{$validated['ticket_number']} has been created for your order",
                'data' => ['ticket_id' => $ticket->id],
                'is_read' => false,
            ]);
        }

        return back()->with('success', 'Dispute ticket created successfully.');
    }

    public function update(Request $request, VendorDisputeTicket $vendorDisputeTicket)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor || $vendorDisputeTicket->vendor_id !== $vendor->id) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => 'required|in:open,in_progress,resolved,closed',
            'response' => 'nullable|string|max:2000',
        ]);

        $updateData = ['status' => $validated['status']];
        
        if ($validated['status'] === 'resolved') {
            $updateData['resolved_at'] = now();
        }

        $vendorDisputeTicket->update($updateData);
        
        // Create notification for buyer
        if ($vendorDisputeTicket->buyer_id) {
            \App\Models\Buyer\BuyerNotification::create([
                'buyer_id' => $vendorDisputeTicket->buyer_id,
                'type' => 'dispute_ticket_update',
                'title' => 'Dispute Ticket Updated',
                'message' => "Dispute ticket #{$vendorDisputeTicket->ticket_number} status has been updated to {$validated['status']}",
                'data' => ['ticket_id' => $vendorDisputeTicket->id],
                'is_read' => false,
            ]);
        }

        return back()->with('success', 'Dispute ticket updated successfully.');
    }
}

