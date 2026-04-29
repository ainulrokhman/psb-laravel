<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Tambahkan tipe image untuk menampilkan gambar panduan di form biodata
        DB::statement("ALTER TABLE biodata_field_configs MODIFY COLUMN field_type ENUM('text', 'number', 'select', 'date', 'email', 'textarea', 'file', 'divider', 'image') NOT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Kembalikan tanpa tipe image
        DB::statement("ALTER TABLE biodata_field_configs MODIFY COLUMN field_type ENUM('text', 'number', 'select', 'date', 'email', 'textarea', 'file', 'divider') NOT NULL");
    }
};




