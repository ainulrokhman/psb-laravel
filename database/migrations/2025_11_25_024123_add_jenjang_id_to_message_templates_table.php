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
        Schema::table('message_templates', function (Blueprint $table) {
            // Add jenjang_id column (nullable for default templates)
            $table->unsignedBigInteger('jenjang_id')->nullable()->after('type');
            
            // Add index for performance (type + jenjang_id + is_active)
            $table->index(['type', 'jenjang_id', 'is_active'], 'idx_type_jenjang_active');
            
            // Add foreign key constraint
            $table->foreign('jenjang_id')->references('id')->on('jenjangs')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('message_templates', function (Blueprint $table) {
            // Drop foreign key first
            $table->dropForeign(['jenjang_id']);
            
            // Drop index
            $table->dropIndex('idx_type_jenjang_active');
            
            // Drop column
            $table->dropColumn('jenjang_id');
        });
    }
};
