<?php

namespace App\Console\Commands;

use App\Models\Vendor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CreditVendors extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'vendors:credit {amount=200 : The amount to credit each vendor}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Credit all vendors with a specified amount (default: $200)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $amount = (float) $this->argument('amount');
        
        if ($amount <= 0) {
            $this->error('Amount must be greater than 0');
            return 1;
        }

        $this->info("Crediting all vendors with $" . number_format($amount, 2) . "...");

        $vendors = Vendor::all();
        $count = 0;
        $totalCredited = 0;

        DB::transaction(function () use ($vendors, $amount, &$count, &$totalCredited) {
            foreach ($vendors as $vendor) {
                $currentBalance = (float) ($vendor->wallet_balance ?? 0);
                $newBalance = $currentBalance + $amount;
                
                $vendor->update([
                    'wallet_balance' => $newBalance
                ]);
                
                $count++;
                $totalCredited += $amount;
                
                // Create earning record for tracking
                try {
                    \App\Models\VendorEarning::create([
                        'vendor_id' => $vendor->user_id,
                        'type' => 'adjustment', // Use 'adjustment' type for admin credits
                        'amount' => $amount,
                        'status' => 'paid',
                        'description' => 'Admin credit - Initial balance',
                        'paid_at' => now(),
                    ]);
                } catch (\Exception $e) {
                    // If earning record creation fails, just log it but continue
                    // The wallet balance has already been updated
                    $this->warn("Could not create earning record for vendor {$vendor->id}: " . $e->getMessage());
                }
            }
        });

        $this->info("✓ Successfully credited {$count} vendor(s) with $" . number_format($amount, 2) . " each");
        $this->info("✓ Total amount credited: $" . number_format($totalCredited, 2));

        return 0;
    }
}

