<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorBankAccount;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VendorBankAccountController extends Controller
{
    public function index(): Response
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return redirect()->route('vendor.dashboard')->with('error', 'Vendor profile not found.');
        }
        
        $bankAccounts = VendorBankAccount::where('vendor_id', $vendor->user_id)
            ->where('is_active', true)
            ->orderBy('is_default', 'desc')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($account) {
                return [
                    'id' => $account->id,
                    'bank_name' => $account->bank_name,
                    'account_name' => $account->account_name,
                    'account_number' => $this->maskAccountNumber($account->account_number),
                    'swift_code' => $account->swift_code,
                    'is_default' => $account->is_default,
                    'is_primary' => $account->is_default, // For frontend compatibility
                ];
            });
        
        return Inertia::render('vendor/BankPaymentSettings', [
            'bankAccounts' => $bankAccounts,
        ]);
    }
    
    public function store(Request $request)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor) {
            return back()->withErrors(['error' => 'Vendor profile not found.']);
        }
        
        $validated = $request->validate([
            'bank_name' => 'required|string|max:255',
            'account_name' => 'required|string|max:255',
            'account_number' => 'required|string|max:20',
            'swift_code' => 'nullable|string|max:20',
        ]);
        
        // Check if this is the first account (set as default)
        $isFirstAccount = VendorBankAccount::where('vendor_id', $vendor->user_id)
            ->where('is_active', true)
            ->count() === 0;
        
        // If setting as default, unset other defaults
        if ($isFirstAccount) {
            VendorBankAccount::where('vendor_id', $vendor->user_id)->update(['is_default' => false]);
        }
        
        $bankAccount = VendorBankAccount::create([
            'vendor_id' => $vendor->user_id,
            'bank_name' => $validated['bank_name'],
            'account_name' => $validated['account_name'],
            'account_number' => $validated['account_number'],
            'swift_code' => $validated['swift_code'] ?? null,
            'is_default' => $isFirstAccount,
            'is_active' => true,
        ]);
        
        return back()->with('success', 'Bank account added successfully!');
    }
    
    public function setDefault(VendorBankAccount $bankAccount)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor || $bankAccount->vendor_id !== $vendor->user_id) {
            return back()->withErrors(['error' => 'Unauthorized.']);
        }
        
        // Unset all other defaults
        VendorBankAccount::where('vendor_id', $vendor->user_id)->update(['is_default' => false]);
        
        // Set this one as default
        $bankAccount->update(['is_default' => true]);
        
        return back()->with('success', 'Primary bank account updated!');
    }
    
    public function destroy(VendorBankAccount $bankAccount)
    {
        $user = auth()->user();
        $vendor = $user->vendor;
        
        if (!$vendor || $bankAccount->vendor_id !== $vendor->user_id) {
            return back()->withErrors(['error' => 'Unauthorized.']);
        }
        
        // Check if it's the default account and there are other accounts
        $activeAccountsCount = VendorBankAccount::where('vendor_id', $vendor->user_id)
            ->where('is_active', true)
            ->count();
        
        if ($bankAccount->is_default && $activeAccountsCount > 1) {
            return back()->withErrors(['error' => 'Cannot delete primary account if other accounts exist. Please set another account as primary first.']);
        }
        
        // Soft delete by setting is_active to false
        $bankAccount->update(['is_active' => false]);
        
        // If this was the default and there are other accounts, set the first one as default
        if ($bankAccount->is_default) {
            $firstAccount = VendorBankAccount::where('vendor_id', $vendor->user_id)
                ->where('is_active', true)
                ->where('id', '!=', $bankAccount->id)
                ->first();
            if ($firstAccount) {
                $firstAccount->update(['is_default' => true]);
            }
        }
        
        return back()->with('success', 'Bank account deleted successfully!');
    }
    
    private function maskAccountNumber(string $accountNumber): string
    {
        if (strlen($accountNumber) <= 4) {
            return str_repeat('*', strlen($accountNumber));
        }
        return '**** **** **** ' . substr($accountNumber, -4);
    }
}

