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
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('custom_form_cost')->nullable()->after('phone')
                  ->comment('Override biaya formulir per user; null = ikut jenjang/global');
            $table->boolean('is_free_registration')->default(false)->after('custom_form_cost')
                  ->comment('Jika true, user dibebaskan dari biaya pendaftaran formulir');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['custom_form_cost', 'is_free_registration']);
        });
    }
};
