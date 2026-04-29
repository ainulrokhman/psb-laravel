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
            $table->string('gender', 15)->nullable()->after('group')->comment('Laki-laki | Perempuan | null (keduanya)');
            $table->foreignId('student_kategori_id')->nullable()->after('gender')->constrained('kategoris')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('baya_jenis', function (Blueprint $table) {
            $table->dropForeign(['student_kategori_id']);
            $table->dropColumn(['gender', 'student_kategori_id']);
        });
    }
};
