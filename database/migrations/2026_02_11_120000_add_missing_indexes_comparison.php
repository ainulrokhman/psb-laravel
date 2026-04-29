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
        Schema::table('tagihans', function (Blueprint $table) {
            $table->index('user_id');
        });

        Schema::table('form_answers', function (Blueprint $table) {
            $table->index('user_id');
            $table->index('form_question_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tagihans', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
        });

        Schema::table('form_answers', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
            $table->dropIndex(['form_question_id']);
        });
    }
};
