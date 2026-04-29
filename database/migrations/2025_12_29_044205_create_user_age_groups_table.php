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
        Schema::create('user_age_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->onDelete('cascade')
                ->comment('User yang di-assign kelompok usia');
            $table->string('age_group', 50)
                ->comment('Kelompok usia: KB, TK A, TK B, dll');
            $table->date('reference_date')
                ->comment('Tanggal referensi yang digunakan saat assign');
            $table->timestamps();

            $table->unique('user_id', 'idx_user_age_groups_user_unique');
            $table->index('age_group', 'idx_user_age_groups_age_group');
            $table->index(['user_id', 'age_group'], 'idx_user_age_groups_user_group');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_age_groups');
    }
};
