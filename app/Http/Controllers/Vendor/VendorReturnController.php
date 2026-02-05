<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorReturnRequest;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VendorReturnController extends Controller
{
    public function index(Request $request): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        $query = $vendor->returnRequests()
            ->with(['order', 'buyer', 'buyerOrder'])
            ->latest();
        
        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }
        
        $returns = $query->paginate(15);

        return Inertia::render('vendor/orders/ReturnsRefunds', [
            'returns' => [
                'data' => $returns->items(),
                'links' => $returns->linkCollection()->toArray(),
                'current_page' => $returns->currentPage(),
                'last_page' => $returns->lastPage(),
                'per_page' => $returns->perPage(),
                'total' => $returns->total(),
                'from' => $returns->firstItem(),
                'to' => $returns->lastItem(),
            ],
            'filters' => $request->only(['status']),
        ]);
    }

    public function update(Request $request, VendorReturnRequest $vendorReturnRequest)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor || $vendorReturnRequest->vendor_id !== $vendor->id) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => 'required|in:pending,approved,rejected,refunded',
            'refund_notes' => 'nullable|string|max:1000',
        ]);

        $updateData = $validated;
        
        if ($validated['status'] === 'refunded' || $validated['status'] === 'approved') {
            $updateData['processed_at'] = now();

            // If refunded, update order and credit buyer wallet
            if ($validated['status'] === 'refunded' && $vendorReturnRequest->buyerOrder && $vendorReturnRequest->buyer_id) {
                $vendorReturnRequest->buyerOrder->update(['payment_status' => 'refunded']);
                $buyer = $vendorReturnRequest->buyer;
                $currentBalance = (float) ($buyer->wallet_balance ?? 0);
                $newBalance = $currentBalance + (float) $vendorReturnRequest->amount;
                $buyer->update(['wallet_balance' => $newBalance]);
                \App\Models\Buyer\BuyerWalletTransaction::create([
                    'buyer_id' => $buyer->id,
                    'order_id' => $vendorReturnRequest->buyer_order_id,
                    'type' => 'refund',
                    'amount' => $vendorReturnRequest->amount,
                    'balance_after' => $newBalance,
                    'description' => "Refund for return request #{$vendorReturnRequest->request_number}",
                    'reference' => 'RET-' . $vendorReturnRequest->id,
                ]);
            }
        }

        $vendorReturnRequest->update($updateData);
        
        // Create notification for buyer
        if ($vendorReturnRequest->buyer_id) {
            \App\Models\Buyer\BuyerNotification::create([
                'buyer_id' => $vendorReturnRequest->buyer_id,
                'type' => 'return_request_update',
                'title' => 'Return Request Updated',
                'message' => "Your return request #{$vendorReturnRequest->request_number} status has been updated to {$validated['status']}",
                'data' => ['return_request_id' => $vendorReturnRequest->id],
                'is_read' => false,
            ]);
        }

        return back()->with('success', 'Return request updated successfully.');
    }
}

