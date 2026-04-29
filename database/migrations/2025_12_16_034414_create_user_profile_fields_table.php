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
        Schema::create('user_profile_fields', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('field_name', 100);
            $table->text('field_value')->nullable();
            $table->string('field_type', 50)->default('text');
            $table->timestamps();

            // Index untuk performance
            $table->index('user_id', 'idx_profile_user_id');
            $table->index('field_name', 'idx_profile_field_name');
            $table->index(['user_id', 'field_type'], 'idx_profile_user_field_type');

            // Unique constraint untuk prevent duplicate
            $table->unique(['user_id', 'field_name'], 'unique_profile_user_field');

            // Foreign key dengan cascade delete
            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_profile_fields');
    }
};
