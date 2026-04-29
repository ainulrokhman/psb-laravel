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
        Schema::create('interview_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('interview_question_id')->constrained('interview_questions')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->text('answer_text')->nullable(); // untuk essay
            $table->foreignId('selected_option_id')->nullable()->constrained('interview_options')->onDelete('set null'); // untuk multiple choice
            $table->text('notes')->nullable(); // catatan admin
            $table->enum('filled_by', ['admin', 'student'])->default('admin');
            $table->timestamps();

            $table->unique(['interview_question_id', 'user_id', 'selected_option_id'], 'interview_answers_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('interview_answers');
    }
};
