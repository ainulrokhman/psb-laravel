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
        Schema::create('seleksi_point_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('seleksi_point_categories')->cascadeOnDelete();
            $table->string('operator'); // >=, <=, between, =, boolean_true
            $table->string('value_1')->nullable();
            $table->string('value_2')->nullable();
            $table->integer('point')->default(0);
            $table->boolean('is_default_else')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seleksi_point_rules');
    }
};
