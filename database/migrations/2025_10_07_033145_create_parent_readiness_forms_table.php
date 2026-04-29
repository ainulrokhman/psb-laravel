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
        Schema::create('parent_readiness_forms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('form_type')->default('parent_readiness'); // Jenis form
            $table->string('status')->default('pending'); // pending, submitted, approved, rejected
            $table->text('notes')->nullable(); // Catatan dari admin
            $table->string('original_pdf_path')->nullable(); // Path PDF asli yang di-download
            $table->string('signed_pdf_path')->nullable(); // Path PDF yang sudah ditandatangani
            $table->string('admin_notes')->nullable(); // Catatan admin
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->onDelete('set null'); // Admin yang review
            $table->timestamp('submitted_at')->nullable(); // Waktu submit
            $table->timestamp('reviewed_at')->nullable(); // Waktu review
            $table->timestamps();

            // Indexes
            $table->index(['user_id', 'status']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('parent_readiness_forms');
    }
};
