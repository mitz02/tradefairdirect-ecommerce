<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banner_slot_pricings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('banner_slot_id')->constrained('banner_slots')->cascadeOnDelete();
            $table->unsignedInteger('duration_days');
            $table->decimal('price', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
        });

        $slots = DB::table('banner_slots')->pluck('id', 'code');
        $defaultDurations = [
            ['duration_days' => 7, 'price' => 15000, 'display_order' => 1],
            ['duration_days' => 14, 'price' => 27000, 'display_order' => 2],
            ['duration_days' => 30, 'price' => 50000, 'display_order' => 3],
        ];

        foreach ($slots as $code => $slotId) {
            $rows = array_map(function ($row) use ($slotId) {
                return array_merge($row, ['banner_slot_id' => $slotId]);
            }, $defaultDurations);
            DB::table('banner_slot_pricings')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('banner_slot_pricings');
    }
};

