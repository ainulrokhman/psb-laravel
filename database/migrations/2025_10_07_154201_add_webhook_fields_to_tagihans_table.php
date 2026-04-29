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
            $table->string('transaction_id')->nullable()->after('snap_token');
            $table->string('payment_type')->nullable()->after('transaction_id');
            $table->timestamp('settlement_time')->nullable()->after('payment_type');
            $table->json('webhook_data')->nullable()->after('settlement_time');
            $table->timestamp('last_webhook_at')->nullable()->after('webhook_data');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tagihans', function (Blueprint $table) {
            $table->dropColumn([
                'transaction_id',
                'payment_type',
                'settlement_time',
                'webhook_data',
                'last_webhook_at'
            ]);
        });
    }
};
