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
        Schema::create('referral_relationships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('referred_id')->constrained('users')->onDelete('cascade');
            $table->string('referral_code_used', 20);
            $table->enum('status', ['pending', 'completed', 'cancelled'])->default('pending');
            $table->enum('reward_status', ['pending', 'given', 'expired'])->default('pending');
            $table->json('metadata')->nullable(); // Untuk menyimpan data tambahan
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['referrer_id', 'referred_id'], 'unique_referral_pair');
            $table->index('referrer_id');
            $table->index('referred_id');
            $table->index('referral_code_used');
            $table->index('status');
            $table->index('reward_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('referral_relationships');
    }
};
