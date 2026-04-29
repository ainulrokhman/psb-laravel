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
        // Update enum field_type to include 'divider'
        DB::statement("ALTER TABLE biodata_field_configs MODIFY COLUMN field_type ENUM('text', 'number', 'select', 'date', 'email', 'textarea', 'file', 'divider') NOT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert back to original enum (remove 'divider')
        DB::statement("ALTER TABLE biodata_field_configs MODIFY COLUMN field_type ENUM('text', 'number', 'select', 'date', 'email', 'textarea', 'file') NOT NULL");
    }
};
