<?php

namespace App\Console\Commands;

use App\Models\FlashSale;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProcessFlashSales extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'flash-sales:process';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process flash sales: activate approved ones and expire active ones';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $now = now();

        // Activate approved flash sales that have reached their start time
        $approvedToActivate = FlashSale::where('status', 'approved')
            ->where('start_time', '<=', $now)
            ->where('end_time', '>=', $now)
            ->whereRaw('quantity_sold < quantity_allocated')
            ->get();

        $activatedCount = 0;
        foreach ($approvedToActivate as $flashSale) {
            // Double-check product still has stock
            if ($flashSale->product->stock_quantity >= $flashSale->quantity_allocated) {
                $flashSale->update(['status' => 'active']);
                $activatedCount++;

                // Create notification for vendor
                \App\Models\VendorNotification::create([
                    'vendor_id' => $flashSale->vendor_id,
                    'type' => 'flash_sale_started',
                    'title' => 'Flash Sale Started',
                    'message' => "Your flash sale for {$flashSale->product->name} has started and is now active.",
                    'data' => ['flash_sale_id' => $flashSale->id, 'product_id' => $flashSale->product_id],
                    'is_read' => false,
                ]);
            }
        }

        // Expire active flash sales that have passed their end time or run out of stock
        $expiredCount = 0;
        $expiredFlashSales = FlashSale::where('status', 'active')
            ->where(function($query) use ($now) {
                $query->where('end_time', '<', $now)
                      ->orWhereRaw('quantity_sold >= quantity_allocated');
            })
            ->get();

        foreach ($expiredFlashSales as $flashSale) {
            $flashSale->update(['status' => 'expired']);
            $expiredCount++;

            // Create notification for vendor
            \App\Models\VendorNotification::create([
                'vendor_id' => $flashSale->vendor_id,
                'type' => 'flash_sale_expired',
                'title' => 'Flash Sale Expired',
                'message' => "Your flash sale for {$flashSale->product->name} has expired.",
                'data' => ['flash_sale_id' => $flashSale->id, 'product_id' => $flashSale->product_id],
                'is_read' => false,
            ]);
        }

        $this->info("Processed flash sales:");
        $this->info("- Activated: {$activatedCount}");
        $this->info("- Expired: {$expiredCount}");

        return 0;
    }
}
