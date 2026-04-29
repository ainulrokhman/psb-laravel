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
        Schema::create('referral_rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referral_relationship_id')->constrained('referral_relationships')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->enum('reward_type', ['points', 'discount', 'cashback', 'bonus'])->default('points');
            $table->decimal('reward_value', 10, 2)->default(0);
            $table->enum('status', ['pending', 'claimed', 'expired', 'cancelled'])->default('pending');
            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->json('metadata')->nullable(); // Untuk menyimpan detail reward
            $table->timestamps();

            $table->index('user_id');
            $table->index('referral_relationship_id');
            $table->index('reward_type');
            $table->index('status');
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('referral_rewards');
    }
};
