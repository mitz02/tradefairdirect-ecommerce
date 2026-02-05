<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Approve all existing product reviews so they display on product detail pages.
     * New reviews are created with is_approved=true via BuyerProductReviewController.
     */
    public function up(): void
    {
        DB::table('vendor_product_reviews')
            ->where('is_approved', false)
            ->update(['is_approved' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Cannot safely revert - we don't know which reviews were originally unapproved
    }
};
