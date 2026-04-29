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
        Schema::create('profile_jenjang_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenjang_id')->constrained('jenjangs')->onDelete('cascade');
            $table->foreignId('step_id')->constrained('profile_steps')->onDelete('cascade');
            $table->integer('step_order')->default(0)->comment('Urutan step untuk jenjang ini');
            $table->boolean('is_active')->default(true)->comment('Status aktif step untuk jenjang ini');
            $table->timestamps();

            $table->unique(['jenjang_id', 'step_id'], 'unique_profile_jenjang_step');
            $table->index(['jenjang_id', 'step_order'], 'idx_profile_jenjang_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profile_jenjang_steps');
    }
};
