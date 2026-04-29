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
        Schema::table('jenjangs', function (Blueprint $table) {
            $table->boolean('parent_readiness_form_active')->default(true)->after('profile_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jenjangs', function (Blueprint $table) {
            $table->dropColumn('parent_readiness_form_active');
        });
    }
};
