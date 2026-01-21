<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\Controller;
use App\Models\Logistics\LogisticsWalletTransaction;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LogisticsWalletController extends Controller
{
    /**
     * Display wallet overview
     */
    public function index(): Response
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        return Inertia::render('logistics/wallet/Index', [
            'logisticsUser' => $logisticsUser,
        ]);
    }

    /**
     * Display transaction history
     */
    public function transactions(Request $request): Response
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $query = $logisticsUser->walletTransactions()
            ->with(['order'])
            ->latest();

        // Filter by type
        if ($request->has('type') && $request->type) {
            $query->where('type', $request->type);
        }

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        $transactions = $query->paginate(20);

        return Inertia::render('logistics/wallet/Transactions', [
            'transactions' => $transactions,
            'filters' => $request->only(['type', 'status']),
        ]);
    }

    /**
     * Display earnings report
     */
    public function earnings(Request $request): Response
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        // Get earnings by period
        $period = $request->get('period', 'month'); // day, week, month, year

        $earnings = $logisticsUser->walletTransactions()
            ->where('type', 'earning')
            ->where('status', 'completed')
            ->when($period === 'day', function ($q) {
                return $q->whereDate('created_at', today());
            })
            ->when($period === 'week', function ($q) {
                return $q->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
            })
            ->when($period === 'month', function ($q) {
                return $q->whereMonth('created_at', now()->month)
                    ->whereYear('created_at', now()->year);
            })
            ->when($period === 'year', function ($q) {
                return $q->whereYear('created_at', now()->year);
            })
            ->sum('amount');

        return Inertia::render('logistics/wallet/Earnings', [
            'earnings' => $earnings,
            'period' => $period,
            'logisticsUser' => $logisticsUser,
        ]);
    }

    /**
     * Request withdrawal
     */
    public function withdraw(Request $request)
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $validated = $request->validate([
            'amount' => 'required|numeric|min:1000|max:' . $logisticsUser->withdrawable_balance,
            'withdrawal_method' => 'required|string|in:bank_transfer,paystack,manual',
            'bank_account_name' => 'required_if:withdrawal_method,bank_transfer|string|max:255',
            'bank_account_number' => 'required_if:withdrawal_method,bank_transfer|string|max:20',
            'bank_name' => 'required_if:withdrawal_method,bank_transfer|string|max:255',
        ]);

        if ($logisticsUser->withdrawable_balance < $validated['amount']) {
            return back()->withErrors([
                'amount' => 'Insufficient withdrawable balance.',
            ]);
        }

        try {
            // Create withdrawal transaction
            $transaction = LogisticsWalletTransaction::create([
                'logistics_user_id' => $logisticsUser->id,
                'type' => 'withdrawal',
                'status' => 'pending',
                'amount' => $validated['amount'],
                'balance_before' => $logisticsUser->withdrawable_balance,
                'balance_after' => $logisticsUser->withdrawable_balance - $validated['amount'],
                'withdrawal_method' => $validated['withdrawal_method'],
                'bank_account_name' => $validated['bank_account_name'] ?? null,
                'bank_account_number' => $validated['bank_account_number'] ?? null,
                'bank_name' => $validated['bank_name'] ?? null,
                'description' => 'Withdrawal request',
            ]);

            // Update logistics user balance
            $logisticsUser->decrement('withdrawable_balance', $validated['amount']);

            return back()->with('success', 'Withdrawal request submitted successfully! It will be processed within 24-48 hours.');
        } catch (\Exception $e) {
            \Log::error('Withdrawal error: ' . $e->getMessage());
            return back()->withErrors([
                'error' => 'Failed to process withdrawal request. Please try again.',
            ]);
        }
    }
}
