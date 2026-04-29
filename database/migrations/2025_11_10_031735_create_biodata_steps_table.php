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
        Schema::create('biodata_steps', function (Blueprint $table) {
            $table->id();
            $table->string('step_slug', 50)->unique()->comment('Slug untuk step: santri1, santri2, wali1, dll');
            $table->string('step_name', 255)->comment('Nama step: Kenalkan Dirimu, Data Kesehatan, dll');
            $table->text('step_description')->nullable()->comment('Deskripsi step');
            $table->integer('step_order')->default(0)->comment('Urutan step default');
            $table->enum('step_category', ['santri', 'wali'])->comment('Kategori step: santri atau wali');
            $table->boolean('is_active')->default(true)->comment('Status aktif step');
            $table->boolean('is_default')->default(false)->comment('Step default untuk semua jenjang');
            $table->timestamps();

            $table->index(['step_category', 'step_order'], 'idx_category_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('biodata_steps');
    }
};

