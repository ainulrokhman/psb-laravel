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
        Schema::create('age_group_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenjang_id')
                ->constrained('jenjangs')
                ->onDelete('cascade')
                ->comment('Jenjang yang menggunakan konfigurasi ini');
            $table->string('group_name', 50)
                ->comment('Nama kelompok: KB, TK A, TK B, dll');
            $table->integer('min_age_months')
                ->comment('Usia minimum dalam bulan');
            $table->integer('max_age_months')
                ->comment('Usia maksimum dalam bulan');
            $table->integer('order')->default(0)
                ->comment('Urutan tampil (untuk sorting)');
            $table->boolean('is_active')->default(true)
                ->comment('Aktif/nonaktif konfigurasi ini');
            $table->timestamps();

            $table->index('jenjang_id', 'idx_age_group_configs_jenjang');
            $table->index(['jenjang_id', 'is_active'], 'idx_age_group_configs_jenjang_active');
            $table->index('order', 'idx_age_group_configs_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('age_group_configs');
    }
};
