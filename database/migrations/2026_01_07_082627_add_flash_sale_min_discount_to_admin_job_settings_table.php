<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('admin_job_settings', function (Blueprint $table) {
            $table->decimal('flash_sale_min_discount_percentage', 5, 2)->default(10.00)->after('auto_delete_period_unit');
        });

        // Update existing settings
        DB::table('admin_job_settings')->updateOrInsert(
            ['id' => 1],
            [
                'flash_sale_min_discount_percentage' => 10.00,
                'updated_at' => now(),
            ]
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admin_job_settings', function (Blueprint $table) {
            $table->dropColumn('flash_sale_min_discount_percentage');
        });
    }
};
