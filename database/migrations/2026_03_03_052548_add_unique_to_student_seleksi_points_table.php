<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan unique constraint pada (student_id, category_id)
     * agar upsert() bisa bekerja dengan benar (ON DUPLICATE KEY UPDATE).
     */
    public function up(): void
    {
        Schema::table('student_seleksi_points', function (Blueprint $table) {
            $table->unique(['student_id', 'category_id'], 'ssp_student_category_unique');
        });
    }

    public function down(): void
    {
        Schema::table('student_seleksi_points', function (Blueprint $table) {
            $table->dropUnique('ssp_student_category_unique');
        });
    }
};
