<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('vendor_products', function (Blueprint $table) {
            $table->decimal('weight', 10, 2)->nullable()->after('stock_quantity');
            $table->enum('weight_unit', ['kg', 'g', 'ml', 'l'])->default('kg')->after('weight');
            $table->decimal('length', 10, 2)->nullable()->after('weight_unit');
            $table->decimal('width', 10, 2)->nullable()->after('length');
            $table->decimal('height', 10, 2)->nullable()->after('width');
            $table->enum('dimension_unit', ['cm', 'm', 'in'])->default('cm')->after('height');
            $table->enum('delivery_calculation_method', ['weight', 'dimension', 'both'])->default('weight')->after('dimension_unit');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendor_products', function (Blueprint $table) {
            $table->dropColumn([
                'weight',
                'weight_unit',
                'length',
                'width',
                'height',
                'dimension_unit',
                'delivery_calculation_method',
            ]);
        });
    }
};
