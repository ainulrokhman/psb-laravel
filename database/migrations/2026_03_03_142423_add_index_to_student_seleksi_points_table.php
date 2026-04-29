<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan index pada student_id agar query WHERE student_id = ?
     * dan ORDER BY lebih cepat (terutama saat eager loading seleksiPoints).
     */
    public function up(): void
    {
        Schema::table('student_seleksi_points', function (Blueprint $table) {
            $table->index('student_id', 'ssp_student_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('student_seleksi_points', function (Blueprint $table) {
            $table->dropIndex('ssp_student_id_index');
        });
    }
};
