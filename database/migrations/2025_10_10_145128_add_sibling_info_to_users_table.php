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
            // Sibling 1 information
            $table->string('saudara_1_nama')->nullable()->after('rapor_ipa_sem2');
            $table->string('saudara_1_jenjang')->nullable()->after('saudara_1_nama');
            $table->string('saudara_1_sekolah')->nullable()->after('saudara_1_jenjang');
            $table->string('saudara_1_status')->nullable()->after('saudara_1_sekolah'); // 'peserta_didik' or 'alumni'

            // Sibling 2 information
            $table->string('saudara_2_nama')->nullable()->after('saudara_1_status');
            $table->string('saudara_2_jenjang')->nullable()->after('saudara_2_nama');
            $table->string('saudara_2_sekolah')->nullable()->after('saudara_2_jenjang');
            $table->string('saudara_2_status')->nullable()->after('saudara_2_sekolah');

            // Sibling 3 information
            $table->string('saudara_3_nama')->nullable()->after('saudara_2_status');
            $table->string('saudara_3_jenjang')->nullable()->after('saudara_3_nama');
            $table->string('saudara_3_sekolah')->nullable()->after('saudara_3_jenjang');
            $table->string('saudara_3_status')->nullable()->after('saudara_3_sekolah');

            // Sibling 4 information
            $table->string('saudara_4_nama')->nullable()->after('saudara_3_status');
            $table->string('saudara_4_jenjang')->nullable()->after('saudara_4_nama');
            $table->string('saudara_4_sekolah')->nullable()->after('saudara_4_jenjang');
            $table->string('saudara_4_status')->nullable()->after('saudara_4_sekolah');

            // Sibling 5 information
            $table->string('saudara_5_nama')->nullable()->after('saudara_4_status');
            $table->string('saudara_5_jenjang')->nullable()->after('saudara_5_nama');
            $table->string('saudara_5_sekolah')->nullable()->after('saudara_5_jenjang');
            $table->string('saudara_5_status')->nullable()->after('saudara_5_sekolah');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'saudara_1_nama',
                'saudara_1_jenjang',
                'saudara_1_sekolah',
                'saudara_1_status',
                'saudara_2_nama',
                'saudara_2_jenjang',
                'saudara_2_sekolah',
                'saudara_2_status',
                'saudara_3_nama',
                'saudara_3_jenjang',
                'saudara_3_sekolah',
                'saudara_3_status',
                'saudara_4_nama',
                'saudara_4_jenjang',
                'saudara_4_sekolah',
                'saudara_4_status',
                'saudara_5_nama',
                'saudara_5_jenjang',
                'saudara_5_sekolah',
                'saudara_5_status'
            ]);
        });
    }
};
