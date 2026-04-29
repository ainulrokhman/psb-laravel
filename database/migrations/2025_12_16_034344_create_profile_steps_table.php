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
        Schema::create('profile_steps', function (Blueprint $table) {
            $table->id();
            $table->string('step_slug', 50)->unique()->comment('Slug untuk step: personal, contact, education, dll');
            $table->string('step_name', 255)->comment('Nama step: Data Pribadi, Kontak, Pendidikan, dll');
            $table->text('step_description')->nullable()->comment('Deskripsi step');
            $table->integer('step_order')->default(0)->comment('Urutan step default');
            $table->boolean('is_active')->default(true)->comment('Status aktif step');
            $table->boolean('is_default')->default(false)->comment('Step default untuk semua jenjang');
            $table->timestamps();

            $table->index('step_order', 'idx_profile_step_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profile_steps');
    }
};
