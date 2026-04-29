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
        Schema::table('users', function (Blueprint $table) {
            // Rapor grades for semester 1
            $table->decimal('rapor_bahasa_indonesia_sem1', 3, 1)->nullable()->after('riwayat_penyakit');
            $table->decimal('rapor_matematika_sem1', 3, 1)->nullable()->after('rapor_bahasa_indonesia_sem1');
            $table->decimal('rapor_ipa_sem1', 3, 1)->nullable()->after('rapor_matematika_sem1');

            // Rapor grades for semester 2
            $table->decimal('rapor_bahasa_indonesia_sem2', 3, 1)->nullable()->after('rapor_ipa_sem1');
            $table->decimal('rapor_matematika_sem2', 3, 1)->nullable()->after('rapor_bahasa_indonesia_sem2');
            $table->decimal('rapor_ipa_sem2', 3, 1)->nullable()->after('rapor_matematika_sem2');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'rapor_bahasa_indonesia_sem1',
                'rapor_matematika_sem1',
                'rapor_ipa_sem1',
                'rapor_bahasa_indonesia_sem2',
                'rapor_matematika_sem2',
                'rapor_ipa_sem2'
            ]);
        });
    }
};
