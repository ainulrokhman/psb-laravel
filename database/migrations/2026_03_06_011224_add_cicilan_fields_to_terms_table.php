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
        Schema::table('terms', function (Blueprint $table) {
            $table->unsignedBigInteger('outstanding_amount')->default(0)
                  ->after('total')
                  ->comment('Sisa cicilan yang belum ditagihkan (dari item charge_remaining=true)');
            $table->unsignedBigInteger('paid_amount')->default(0)
                  ->after('outstanding_amount')
                  ->comment('Total yang sudah dibayar lunas');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('terms', function (Blueprint $table) {
            $table->dropColumn(['outstanding_amount', 'paid_amount']);
        });
    }
};
