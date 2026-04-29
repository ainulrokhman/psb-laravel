<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seleksi_point_settings', function (Blueprint $table) {
            // Tanggal acuan untuk menghitung usia santri (misal: 1 Juli tahun ajaran baru)
            // Jika null, gunakan tanggal hari ini (Carbon::now())
            $table->date('age_reference_date')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('seleksi_point_settings', function (Blueprint $table) {
            $table->dropColumn('age_reference_date');
        });
    }
};
