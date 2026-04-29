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
        Schema::create('parent_readiness_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenjang_id')->constrained('jenjangs')->onDelete('cascade');
            $table->string('template_path'); // Path to PDF template
            $table->string('original_filename')->nullable(); // Original filename
            $table->text('description')->nullable(); // Optional description
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Indexes
            $table->index('jenjang_id');
            $table->index('is_active');
            $table->unique('jenjang_id'); // One template per jenjang
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('parent_readiness_templates');
    }
};
