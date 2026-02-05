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
        Schema::table('sponsored_products', function (Blueprint $table) {
            $table->string('approval_status', 20)->nullable()->after('is_active')
                ->comment('pending, approved, rejected. Null = admin-created (treated as approved).');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sponsored_products', function (Blueprint $table) {
            $table->dropColumn('approval_status');
        });
    }
};
