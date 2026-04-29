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
        Schema::create('referral_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->enum('activity_type', [
                'code_generated',
                'code_shared',
                'referral_used',
                'reward_claimed',
                'code_activated',
                'code_deactivated'
            ])->index();
            $table->string('referral_code', 20)->nullable();
            $table->foreignId('referral_relationship_id')->nullable()->constrained('referral_relationships')->onDelete('set null');
            $table->json('metadata')->nullable(); // Untuk menyimpan data tambahan
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->index('referral_code');
            $table->index('referral_relationship_id');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('referral_activities');
    }
};
