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
        Schema::table('baya_jenis', function (Blueprint $table) {
            $table->foreignId('age_group_config_id')
                ->nullable()
                ->after('jenjang_id')
                ->constrained('age_group_configs')
                ->onDelete('cascade')
                ->comment('Kelompok usia untuk biaya ini (nullable = berlaku untuk semua kelompok usia)');
            $table->index('age_group_config_id', 'idx_baya_jenis_age_group_config');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('baya_jenis', function (Blueprint $table) {
            $table->dropForeign(['age_group_config_id']);
            $table->dropIndex('idx_baya_jenis_age_group_config');
            $table->dropColumn('age_group_config_id');
        });
    }
};
