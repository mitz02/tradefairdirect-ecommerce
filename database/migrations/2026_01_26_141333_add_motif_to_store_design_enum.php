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
        // For SQLite, modify the CHECK constraint by recreating the column
        if (DB::getDriverName() === 'sqlite') {
            DB::statement("PRAGMA foreign_keys=off");
            
            // Get table schema
            $schema = DB::select("SELECT sql FROM sqlite_master WHERE type='table' AND name='vendors'");
            if (empty($schema)) {
                return;
            }
            
            $createSql = $schema[0]->sql;
            
            // Check if motif is already in the constraint
            if (strpos($createSql, "'motif'") !== false) {
                DB::statement("PRAGMA foreign_keys=on");
                return;
            }
            
            // Backup data
            DB::statement("CREATE TABLE vendors_backup AS SELECT * FROM vendors");
            
            // Replace the constraint - handle different quote styles
            $oldConstraint = 'check ("store_design" in (\'default\', \'eco_fresh\', \'classic_grid\', \'featured_hero\', \'masonry_magazine\'))';
            $newConstraint = 'check ("store_design" in (\'default\', \'eco_fresh\', \'classic_grid\', \'featured_hero\', \'masonry_magazine\', \'motif\'))';
            
            $newSql = str_replace($oldConstraint, $newConstraint, $createSql);
            
            // If that didn't work, try without spaces
            if ($newSql === $createSql) {
                $oldConstraint = 'check("store_design" in (\'default\', \'eco_fresh\', \'classic_grid\', \'featured_hero\', \'masonry_magazine\'))';
                $newConstraint = 'check("store_design" in (\'default\', \'eco_fresh\', \'classic_grid\', \'featured_hero\', \'masonry_magazine\', \'motif\'))';
                $newSql = str_replace($oldConstraint, $newConstraint, $createSql);
            }
            
            // If still didn't work, try with the full column definition
            if ($newSql === $createSql) {
                $oldConstraint = '"store_design" varchar check ("store_design" in (\'default\', \'eco_fresh\', \'classic_grid\', \'featured_hero\', \'masonry_magazine\'))';
                $newConstraint = '"store_design" varchar check ("store_design" in (\'default\', \'eco_fresh\', \'classic_grid\', \'featured_hero\', \'masonry_magazine\', \'motif\'))';
                $newSql = str_replace($oldConstraint, $newConstraint, $createSql);
            }
            
            if ($newSql === $createSql) {
                DB::statement("DROP TABLE vendors_backup");
                DB::statement("PRAGMA foreign_keys=on");
                throw new \Exception("Failed to update CHECK constraint - pattern not found");
            }
            
            // Drop and recreate table
            DB::statement("DROP TABLE vendors");
            DB::statement($newSql);
            
            // Restore data
            DB::statement("INSERT INTO vendors SELECT * FROM vendors_backup");
            DB::statement("DROP TABLE vendors_backup");
            
            DB::statement("PRAGMA foreign_keys=on");
        } else {
            // For MySQL/PostgreSQL, modify the enum directly
            DB::statement("ALTER TABLE vendors MODIFY COLUMN store_design ENUM('default', 'eco_fresh', 'classic_grid', 'featured_hero', 'masonry_magazine', 'motif') DEFAULT 'default'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            // Convert 'motif' values back to 'default' before reverting
            DB::statement("UPDATE vendors SET store_design = 'default' WHERE store_design = 'motif'");
            
            DB::statement("PRAGMA foreign_keys=off");
            
            $schema = DB::select("SELECT sql FROM sqlite_master WHERE type='table' AND name='vendors'");
            if (empty($schema)) {
                return;
            }
            
            $createSql = $schema[0]->sql;
            DB::statement("CREATE TABLE vendors_backup AS SELECT * FROM vendors");
            
            // Remove motif from constraint
            $oldConstraint = 'check ("store_design" in (\'default\', \'eco_fresh\', \'classic_grid\', \'featured_hero\', \'masonry_magazine\', \'motif\'))';
            $newConstraint = 'check ("store_design" in (\'default\', \'eco_fresh\', \'classic_grid\', \'featured_hero\', \'masonry_magazine\'))';
            
            $newSql = str_replace($oldConstraint, $newConstraint, $createSql);
            
            if ($newSql === $createSql) {
                $oldConstraint = 'check("store_design" in (\'default\', \'eco_fresh\', \'classic_grid\', \'featured_hero\', \'masonry_magazine\', \'motif\'))';
                $newConstraint = 'check("store_design" in (\'default\', \'eco_fresh\', \'classic_grid\', \'featured_hero\', \'masonry_magazine\'))';
                $newSql = str_replace($oldConstraint, $newConstraint, $createSql);
            }
            
            DB::statement("DROP TABLE vendors");
            DB::statement($newSql);
            DB::statement("INSERT INTO vendors SELECT * FROM vendors_backup");
            DB::statement("DROP TABLE vendors_backup");
            
            DB::statement("PRAGMA foreign_keys=on");
        } else {
            DB::statement("ALTER TABLE vendors MODIFY COLUMN store_design ENUM('default', 'eco_fresh', 'classic_grid', 'featured_hero', 'masonry_magazine') DEFAULT 'default'");
        }
    }
};
