<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\VendorProduct;
use Illuminate\Support\Facades\DB;

class DeleteVendorProducts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'vendor:delete-all-products {--force : Force deletion without confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete all vendor products and their related data from the database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $count = VendorProduct::count();
        
        if ($count === 0) {
            $this->info('No vendor products found in the database.');
            return 0;
        }

        if (!$this->option('force')) {
            if (!$this->confirm("Are you sure you want to delete {$count} vendor product(s) and all related data? This action cannot be undone!")) {
                $this->info('Operation cancelled.');
                return 0;
            }
        }

        $this->info("Deleting {$count} vendor product(s) and related data...");

        try {
            DB::beginTransaction();

            // Delete related data first (though cascading should handle this)
            DB::table('vendor_product_categories')->delete();
            DB::table('vendor_product_tags')->delete();
            DB::table('vendor_product_attributes')->delete();
            DB::table('vendor_product_variations')->delete();
            DB::table('vendor_product_reviews')->delete();
            DB::table('product_promotions')->whereNotNull('product_id')->delete();
            
            // Delete vendor order items that reference products
            DB::table('vendor_order_items')->whereNotNull('product_id')->delete();

            // Finally delete the products
            VendorProduct::query()->delete();

            DB::commit();

            $this->info("Successfully deleted {$count} vendor product(s) and all related data.");
            return 0;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("Error deleting products: " . $e->getMessage());
            return 1;
        }
    }
}
