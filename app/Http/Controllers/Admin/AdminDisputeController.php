<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerDispute;
use App\Models\VendorReturnRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AdminDisputeController extends Controller
{
    /**
     * Display disputes and return requests
     */
    public function index(Request $request): Response
    {
        $disputeTab = $request->get('tab', 'disputes');

        $disputes = BuyerDispute::with(['buyer', 'order', 'vendor.user'])
            ->when($request->status && $disputeTab === 'disputes', fn ($q) => $q->where('status', $request->status))
            ->when($request->search, fn ($q) => $q->where(function ($query) use ($request) {
                $query->where('dispute_number', 'like', '%' . $request->search . '%')
                    ->orWhere('subject', 'like', '%' . $request->search . '%')
                    ->orWhereHas('buyer', fn ($b) => $b->where('name', 'like', '%' . $request->search . '%')
                        ->orWhere('email', 'like', '%' . $request->search . '%'));
            }))
            ->latest()
            ->paginate(15, ['*'], 'disputes_page');

        $returns = VendorReturnRequest::with(['buyer', 'buyerOrder', 'vendor.user', 'order'])
            ->when($request->status && $disputeTab === 'returns', fn ($q) => $q->where('status', $request->status))
            ->when($request->search, fn ($q) => $q->where(function ($query) use ($request) {
                $query->where('request_number', 'like', '%' . $request->search . '%')
                    ->orWhere('customer_name', 'like', '%' . $request->search . '%')
                    ->orWhereHas('buyer', fn ($b) => $b->where('name', 'like', '%' . $request->search . '%')
                        ->orWhere('email', 'like', '%' . $request->search . '%'));
            }))
            ->latest()
            ->paginate(15, ['*'], 'returns_page');

        return Inertia::render('admin/disputes/Index', [
            'disputes' => $disputes,
            'returns' => $returns,
            'filters' => $request->only(['tab', 'status', 'search']),
        ]);
    }

    /**
     * Show dispute detail
     */
    public function showDispute(BuyerDispute $dispute): Response
    {
        $dispute->load(['buyer', 'order.items.product', 'vendor.user', 'resolvedByAdmin']);

        return Inertia::render('admin/disputes/ShowDispute', [
            'dispute' => $dispute,
        ]);
    }

    /**
     * Resolve a buyer dispute
     */
    public function resolveDispute(BuyerDispute $dispute, Request $request)
    {
        $validated = $request->validate([
            'status' => 'required|in:resolved,closed,rejected',
            'resolution_type' => 'required|in:refund,partial_refund,replacement,rejected',
            'refund_amount' => 'nullable|numeric|min:0',
            'resolution_notes' => 'required|string|max:2000',
        ]);

        if (in_array($validated['resolution_type'], ['refund', 'partial_refund']) && empty($validated['refund_amount'])) {
            return back()->withErrors(['refund_amount' => 'Refund amount is required for refund resolutions.']);
        }

        $refundAmount = in_array($validated['resolution_type'], ['refund', 'partial_refund'])
            ? (float) $validated['refund_amount']
            : null;

        $dispute->update([
            'status' => $validated['status'],
            'resolution_type' => $validated['resolution_type'],
            'refund_amount' => $refundAmount,
            'resolution_notes' => $validated['resolution_notes'],
            'resolved_by' => auth('admin')->id(),
            'resolved_at' => now(),
        ]);

        // Process refund if applicable
        if ($refundAmount && $refundAmount > 0 && $dispute->order) {
            $order = $dispute->order;
            $order->update(['payment_status' => 'refunded']);
            // Credit buyer wallet if they have one (logged-in buyers only)
            if ($order->buyer_id) {
                $buyer = $order->buyer;
                $currentBalance = (float) ($buyer->wallet_balance ?? 0);
                $newBalance = $currentBalance + $refundAmount;
                $buyer->update(['wallet_balance' => $newBalance]);
                \App\Models\Buyer\BuyerWalletTransaction::create([
                    'buyer_id' => $buyer->id,
                    'order_id' => $order->id,
                    'type' => 'refund',
                    'amount' => $refundAmount,
                    'balance_after' => $newBalance,
                    'description' => "Refund for dispute #{$dispute->dispute_number} - Order #{$order->order_number}",
                    'reference' => 'DSP-' . $dispute->id,
                ]);
            }
        }

        if ($dispute->buyer_id) {
            \App\Models\Buyer\BuyerNotification::create([
                'buyer_id' => $dispute->buyer_id,
                'type' => 'dispute_resolved',
                'title' => 'Dispute Resolved',
                'message' => "Your dispute #{$dispute->dispute_number} has been resolved. {$validated['resolution_notes']}",
                'action_url' => "/buyer/support/disputes/{$dispute->id}",
            ]);
        }

        return back()->with('success', 'Dispute resolved successfully.');
    }

    /**
     * Show return request detail
     */
    public function showReturn(VendorReturnRequest $return): Response
    {
        $return->load(['buyer', 'buyerOrder.items.product', 'vendor.user', 'order']);

        return Inertia::render('admin/disputes/ShowReturn', [
            'returnRequest' => $return,
        ]);
    }

    /**
     * Resolve/process a return request (admin override)
     */
    public function resolveReturn(VendorReturnRequest $return, Request $request)
    {
        $validated = $request->validate([
            'status' => 'required|in:approved,rejected,refunded',
            'refund_notes' => 'nullable|string|max:1000',
        ]);

        $return->update([
            'status' => $validated['status'],
            'refund_notes' => $validated['refund_notes'],
            'processed_at' => now(),
        ]);

        if ($validated['status'] === 'refunded' && $return->buyerOrder && $return->buyer_id) {
            $return->buyerOrder->update(['payment_status' => 'refunded']);
            $buyer = $return->buyer;
            $currentBalance = (float) ($buyer->wallet_balance ?? 0);
            $newBalance = $currentBalance + (float) $return->amount;
            $buyer->update(['wallet_balance' => $newBalance]);
            \App\Models\Buyer\BuyerWalletTransaction::create([
                'buyer_id' => $buyer->id,
                'order_id' => $return->buyer_order_id,
                'type' => 'refund',
                'amount' => $return->amount,
                'balance_after' => $newBalance,
                'description' => "Refund for return request #{$return->request_number}",
                'reference' => 'RET-' . $return->id,
            ]);
        }

        \App\Models\Buyer\BuyerNotification::create([
            'buyer_id' => $return->buyer_id,
            'type' => 'return_request_update',
            'title' => 'Return Request Processed',
            'message' => "Your return request #{$return->request_number} has been {$validated['status']} by admin.",
            'data' => ['return_request_id' => $return->id],
        ]);

        return back()->with('success', 'Return request processed successfully.');
    }
}
