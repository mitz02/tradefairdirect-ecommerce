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
        Schema::create('department_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('icon')->comment('Bootstrap icon class');
            $table->boolean('is_enabled')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            
            $table->index('is_enabled');
            $table->index('sort_order');
        });

        Schema::create('department_subcategories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('department_category_id');
            $table->string('name');
            $table->string('slug');
            $table->boolean('is_enabled')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            
            // For SQLite, we'll create the foreign key constraint differently
            if (config('database.default') !== 'sqlite') {
                $table->foreign('department_category_id')->references('id')->on('department_categories')->onDelete('cascade');
            }
            $table->index('department_category_id');
            $table->index('is_enabled');
            $table->index('sort_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('department_subcategories');
        Schema::dropIfExists('department_categories');
    }
};

