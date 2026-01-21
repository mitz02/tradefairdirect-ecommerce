<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_job_settings', function (Blueprint $table) {
            $table->boolean('auto_delete_enabled')->default(false)->after('allowed_file_types');
            $table->integer('auto_delete_period_value')->default(1)->after('auto_delete_enabled');
            $table->enum('auto_delete_period_unit', ['days', 'weeks', 'months'])->default('weeks')->after('auto_delete_period_value');
        });
        
        // Update existing records with default values
        \Illuminate\Support\Facades\DB::table('admin_job_settings')
            ->update([
                'auto_delete_enabled' => false,
                'auto_delete_period_value' => 1,
                'auto_delete_period_unit' => 'weeks',
            ]);
    }

    public function down(): void
    {
        Schema::table('admin_job_settings', function (Blueprint $table) {
            $table->dropColumn(['auto_delete_enabled', 'auto_delete_period_value', 'auto_delete_period_unit']);
        });
    }
};
