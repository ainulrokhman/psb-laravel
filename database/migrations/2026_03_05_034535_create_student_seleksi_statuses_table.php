<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_seleksi_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('jenjang_id')->constrained('jenjangs')->cascadeOnDelete();
            $table->enum('status', ['lolos', 'gagal'])->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'jenjang_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_seleksi_statuses');
    }
};
