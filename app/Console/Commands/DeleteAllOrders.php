<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Buyer\BuyerOrder;
use App\Models\Buyer\BuyerOrderItem;
use App\Models\VendorOrder;
use App\Models\VendorOrderItem;
use Illuminate\Support\Facades\DB;

class DeleteAllOrders extends Command
{
    protected $signature = 'app:delete-all-orders {--force : Force deletion without confirmation}';
    protected $description = 'Deletes all orders and their related data from the database.';

    public function handle()
    {
        if (!$this->option('force') && !$this->confirm('This will permanently delete ALL orders and ALL related data (order items, vendor orders, etc.). Are you sure you want to proceed?')) {
            $this->info('Operation cancelled.');
            return;
        }

        $this->info('Deleting all orders and related data...');

        DB::beginTransaction();
        try {
            // Count orders before deletion
            $buyerOrdersCount = BuyerOrder::count();
            $vendorOrdersCount = VendorOrder::count();
            $buyerOrderItemsCount = BuyerOrderItem::count();
            $vendorOrderItemsCount = VendorOrderItem::count();

            // Delete order items first (due to foreign key constraints)
            BuyerOrderItem::truncate();
            $this->info("Deleted {$buyerOrderItemsCount} buyer order item(s).");

            VendorOrderItem::truncate();
            $this->info("Deleted {$vendorOrderItemsCount} vendor order item(s).");

            // Delete orders
            BuyerOrder::truncate();
            $this->info("Deleted {$buyerOrdersCount} buyer order(s).");

            VendorOrder::truncate();
            $this->info("Deleted {$vendorOrdersCount} vendor order(s).");

            DB::commit();
            $this->info('Successfully deleted all orders and related data.');
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('An error occurred during deletion: ' . $e->getMessage());
        }
    }
}

