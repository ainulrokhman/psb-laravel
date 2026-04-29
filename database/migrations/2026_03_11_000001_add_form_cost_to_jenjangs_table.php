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
            $table->unsignedInteger('form_cost')->nullable()->after('jenjang')
                  ->comment('Biaya formulir pendaftaran khusus jenjang ini; null = ikut setting global');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jenjangs', function (Blueprint $table) {
            $table->dropColumn('form_cost');
        });
    }
};
