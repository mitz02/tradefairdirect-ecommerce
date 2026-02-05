<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorInvoice;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VendorEarningController extends Controller
{
    public function index(Request $request): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        // Get earnings with relationships
        $query = $vendor->earnings()
            ->with(['order', 'buyerOrder.buyer', 'buyerOrder.items'])
            ->latest();
        
        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }
        
        // Filter by type
        if ($request->has('type') && $request->type) {
            $query->where('type', $request->type);
        }
        
        // Date range filter
        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }
        
        $earnings = $query->paginate(15);

        // Calculate statistics - ensure we get actual values from database
        $totalEarnings = (float) $vendor->earnings()
            ->where('status', 'paid')
            ->sum('amount') ?? 0;
        
        $pendingEarnings = (float) $vendor->earnings()
            ->where('status', 'pending')
            ->sum('amount') ?? 0;
        
        // Get current balance from vendor model, default to 0 if null
        $currentBalance = (float) ($vendor->wallet_balance ?? 0);
        
        $pendingPayouts = (float) $vendor->payoutRequests()
            ->whereIn('status', ['pending', 'processing'])
            ->sum('amount') ?? 0;
        
        // Monthly earnings for chart (last 12 months) - Database agnostic approach
        // Get all paid earnings from last 12 months and group by month in PHP
        $monthlyEarnings = $vendor->earnings()
            ->where('status', 'paid')
            ->where('created_at', '>=', now()->subMonths(12))
            ->get()
            ->groupBy(function ($earning) {
                return $earning->created_at->format('Y-m');
            })
            ->map(function ($earnings, $month) {
                return [
                    'month' => $month,
                    'total' => (float) $earnings->sum('amount')
                ];
            })
            ->sortBy('month')
            ->values();

        // Format earnings data for frontend
        $earnings->getCollection()->transform(function ($earning) {
            return [
                'id' => $earning->id,
                'amount' => (float) $earning->amount,
                'commission_amount' => (float) ($earning->commission_amount ?? 0),
                'commission_rate' => (float) ($earning->commission_rate ?? 0),
                'description' => $earning->description ?? 'Earning #' . $earning->id,
                'type' => $earning->type ?? 'order',
                'status' => $earning->status ?? 'pending',
                'created_at' => $earning->created_at?->toISOString(),
                'paid_at' => $earning->paid_at?->toISOString(),
                'buyer_order' => $earning->buyerOrder ? [
                    'id' => $earning->buyerOrder->id,
                    'order_number' => $earning->buyerOrder->order_number ?? null,
                ] : null,
                'order' => $earning->order ? [
                    'id' => $earning->order->id,
                    'order_number' => $earning->order->order_number ?? null,
                ] : null,
            ];
        });

        return Inertia::render('vendor/Earnings', [
            'earnings' => $earnings,
            'totalEarnings' => $totalEarnings,
            'pendingEarnings' => $pendingEarnings,
            'currentBalance' => $currentBalance,
            'pendingPayouts' => $pendingPayouts,
            'monthlyEarnings' => $monthlyEarnings->values(),
            'filters' => $request->only(['status', 'type', 'date_from', 'date_to']),
        ]);
    }

    public function payoutRequests(Request $request): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        $query = $vendor->payoutRequests()
            ->with('admin')
            ->latest();
        
        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }
        
        $requests = $query->paginate(15);
        
        // Get available balance - ensure we get actual value from database
        $availableBalance = (float) ($vendor->wallet_balance ?? 0);
        
        // Get pending payout requests total
        $pendingTotal = (float) ($vendor->payoutRequests()
            ->whereIn('status', ['pending', 'processing'])
            ->sum('amount') ?? 0);
        
        $availableForPayout = max(0, $availableBalance - $pendingTotal);

        // Format payout requests data for frontend
        $requests->getCollection()->transform(function ($req) {
            return [
                'id' => $req->id,
                'reference_number' => $req->reference_number ?? 'PAY-' . $req->id,
                'amount' => (float) $req->amount,
                'payment_method' => $req->payment_method ?? 'bank_transfer',
                'status' => $req->status ?? 'pending',
                'requested_at' => $req->requested_at?->toISOString() ?? $req->created_at?->toISOString(),
                'processed_at' => $req->processed_at?->toISOString(),
                'created_at' => $req->created_at?->toISOString(),
                'notes' => $req->notes ?? null,
                'rejection_reason' => $req->rejection_reason ?? null,
                'admin' => $req->admin ? [
                    'id' => $req->admin->id,
                    'name' => $req->admin->name ?? 'Admin',
                ] : null,
            ];
        });

        return Inertia::render('vendor/earnings/PayoutRequests', [
            'requests' => $requests,
            'availableBalance' => $availableBalance,
            'availableForPayout' => $availableForPayout,
            'pendingTotal' => $pendingTotal,
            'minPayoutAmount' => config('vendor.payout.min_payout_amount', 10),
            'filters' => $request->only(['status']),
        ]);
    }

    public function payoutHistory(Request $request): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        $query = $vendor->payoutRequests()
            ->whereIn('status', ['completed', 'rejected'])
            ->with('admin')
            ->latest();
        
        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }
        
        // Date range filter
        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('processed_at', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('processed_at', '<=', $request->date_to);
        }
        
        $history = $query->paginate(15);
        
        // Calculate totals - ensure we get actual values
        $totalPaid = (float) ($vendor->payoutRequests()
            ->where('status', 'completed')
            ->sum('amount') ?? 0);
        
        $totalRejected = (float) ($vendor->payoutRequests()
            ->where('status', 'rejected')
            ->sum('amount') ?? 0);

        // Format payout history data for frontend
        $history->getCollection()->transform(function ($request) {
            return [
                'id' => $request->id,
                'reference_number' => $request->reference_number ?? 'PAY-' . $request->id,
                'amount' => (float) $request->amount,
                'payment_method' => $request->payment_method ?? 'bank_transfer',
                'status' => $request->status ?? 'completed',
                'requested_at' => $request->requested_at?->toISOString() ?? $request->created_at?->toISOString(),
                'processed_at' => $request->processed_at?->toISOString(),
                'created_at' => $request->created_at?->toISOString(),
                'notes' => $request->notes ?? null,
                'rejection_reason' => $request->rejection_reason ?? null,
                'admin' => $request->admin ? [
                    'id' => $request->admin->id,
                    'name' => $request->admin->name ?? 'Admin',
                ] : null,
            ];
        });

        return Inertia::render('vendor/earnings/PayoutHistory', [
            'history' => $history,
            'totalPaid' => $totalPaid,
            'totalRejected' => $totalRejected,
            'filters' => $request->only(['status', 'date_from', 'date_to']),
        ]);
    }

    public function storePayoutRequest(Request $request)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        $minPayoutAmount = config('vendor.payout.min_payout_amount', 10);
        
        $validated = $request->validate([
            'amount' => 'required|numeric|min:' . $minPayoutAmount,
            'payment_method' => 'required|string|in:bank_transfer,paypal,stripe,other',
            'account_details' => 'required|array',
        ]);
        
        // Check available balance
        $availableBalance = (float) $vendor->wallet_balance;
        $pendingTotal = (float) $vendor->payoutRequests()
            ->whereIn('status', ['pending', 'processing'])
            ->sum('amount');
        $availableForPayout = max(0, $availableBalance - $pendingTotal);
        
        // Check minimum payout amount
        if ($validated['amount'] < $minPayoutAmount) {
            return back()->withErrors(['amount' => "Minimum payout amount is $" . number_format($minPayoutAmount, 2)]);
        }
        
        // Check if balance is sufficient
        if ($availableForPayout <= 0) {
            return back()->withErrors(['amount' => 'Insufficient balance. Your available balance is $' . number_format($availableForPayout, 2) . '. You need at least $' . number_format($minPayoutAmount, 2) . ' to request a payout.']);
        }
        
        if ($validated['amount'] > $availableForPayout) {
            return back()->withErrors(['amount' => 'Insufficient balance. Available: $' . number_format($availableForPayout, 2) . '. You requested: $' . number_format($validated['amount'], 2)]);
        }

        $payoutRequest = $vendor->payoutRequests()->create([
            'reference_number' => 'PAY-' . strtoupper(uniqid()),
            'amount' => $validated['amount'],
            'payment_method' => $validated['payment_method'],
            'account_details' => $validated['account_details'],
            'status' => 'pending',
            'requested_at' => now(),
        ]);
        
        // Create notification for admin
        \App\Models\AdminNotification::create([
            'admin_id' => null, // For all admins
            'type' => 'payout_request',
            'title' => 'New Payout Request',
            'message' => "Vendor {$vendor->store_name} requested a payout of $" . number_format($validated['amount'], 2),
            'data' => ['payout_request_id' => $payoutRequest->id, 'vendor_id' => $vendor->id],
            'is_read' => false,
        ]);

        return back()->with('success', 'Payout request submitted successfully. It will be reviewed by admin.');
    }
    
    public function invoicesStatements(Request $request): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        $query = $vendor->invoices()
            ->latest('invoice_date');
        
        // Filter by type
        if ($request->has('type') && $request->type) {
            $query->where('type', $request->type);
        }
        
        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }
        
        // Date range filter
        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('invoice_date', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('invoice_date', '<=', $request->date_to);
        }
        
        $invoices = $query->paginate(15);

        // Summary stats from database
        $totalInvoicesAmount = (float) $vendor->invoices()
            ->where('status', '!=', 'cancelled')
            ->sum('total');
        $invoicesCount = $vendor->invoices()->count();

        // Format invoice data for frontend
        $invoices->getCollection()->transform(function ($invoice) {
            return [
                'id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number ?? 'N/A',
                'type' => $invoice->type ?? 'earnings',
                'invoice_date' => $invoice->invoice_date?->toISOString(),
                'due_date' => $invoice->due_date?->toISOString(),
                'subtotal' => (float) ($invoice->subtotal ?? 0),
                'tax' => (float) ($invoice->tax ?? 0),
                'total' => (float) ($invoice->total ?? 0),
                'status' => $invoice->status ?? 'draft',
                'items' => $invoice->items ?? [],
            ];
        });

        return Inertia::render('vendor/earnings/InvoicesStatements', [
            'invoices' => $invoices,
            'totalInvoicesAmount' => $totalInvoicesAmount,
            'invoicesCount' => $invoicesCount,
            'filters' => $request->only(['type', 'status', 'date_from', 'date_to']),
        ]);
    }
    
    public function generateInvoice(Request $request)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        $validated = $request->validate([
            'type' => 'required|in:earnings,statement',
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
        ]);
        
        // Get earnings for the period
        $earnings = $vendor->earnings()
            ->with('buyerOrder')
            ->whereBetween('created_at', [$validated['date_from'], $validated['date_to']])
            ->where('status', 'paid')
            ->get();
        
        if ($earnings->isEmpty()) {
            return back()->withErrors(['date_range' => 'No earnings found for the selected period.']);
        }
        
        $subtotal = $earnings->sum('amount');
        $tax = 0; // Calculate tax if applicable
        $total = $subtotal + $tax;
        
        $invoice = $vendor->invoices()->create([
            'invoice_number' => \App\Models\VendorInvoice::generateInvoiceNumber(),
            'type' => $validated['type'],
            'invoice_date' => now(),
            'due_date' => now()->addDays(30),
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total' => $total,
            'status' => 'sent',
            'items' => $earnings->map(function($earning) {
                return [
                    'description' => $earning->description ?? 'Order #' . ($earning->buyerOrder->order_number ?? $earning->order_id),
                    'amount' => $earning->amount,
                    'date' => $earning->created_at->format('Y-m-d'),
                ];
            })->toArray(),
        ]);
        
        // Link earnings to invoice
        $earnings->each(function($earning) use ($invoice) {
            $earning->update(['invoice_id' => $invoice->id]);
        });
        
        return back()->with('success', 'Invoice generated successfully.');
    }
    
    public function downloadInvoice($invoiceId)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        $invoice = $vendor->invoices()->findOrFail($invoiceId);
        
        // Generate PDF (you can use a package like dompdf or snappy)
        // For now, return JSON or redirect to view
        
        return response()->json([
            'invoice' => $invoice,
            'message' => 'PDF generation will be implemented with a PDF library',
        ]);
    }
}

