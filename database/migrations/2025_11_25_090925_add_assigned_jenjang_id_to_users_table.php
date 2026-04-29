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
            // Field untuk menandakan jenjang yang di-assign ke admin jenjang
            // Null = tidak ada assignment (untuk super admin, staff, santri)
            // Filled = admin ini hanya bisa akses data jenjang tertentu
            $table->unsignedBigInteger('assigned_jenjang_id')->nullable()->after('jenjang_id');
            $table->foreign('assigned_jenjang_id')->references('id')->on('jenjangs')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['assigned_jenjang_id']);
            $table->dropColumn('assigned_jenjang_id');
        });
    }
};
