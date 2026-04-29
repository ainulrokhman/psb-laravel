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
        Schema::table('jenjangs', function (Blueprint $table) {
            $table->boolean('age_grouping_active')->default(false)
                ->after('profile_active')
                ->comment('Aktifkan pengelompokan usia otomatis');
            $table->date('age_grouping_reference_date')->nullable()
                ->after('age_grouping_active')
                ->comment('Tanggal referensi perhitungan usia (default: 2026-04-01)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jenjangs', function (Blueprint $table) {
            $table->dropColumn(['age_grouping_active', 'age_grouping_reference_date']);
        });
    }
};
