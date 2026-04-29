<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_seleksi_points', function (Blueprint $table) {
            $table->boolean('is_manual_override')->default(false)->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('student_seleksi_points', function (Blueprint $table) {
            $table->dropColumn('is_manual_override');
        });
    }
};
