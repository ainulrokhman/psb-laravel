<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('settings')->insert([
            [
                'key' => 'midtrans_admin_fee',
                'value' => '4400',
                'type' => 'number',
                'group' => 'midtrans',
                'description' => 'Biaya Admin Midtrans',
                'is_public' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'bsi_admin_fee',
                'value' => '2500',
                'type' => 'number',
                'group' => 'bsi',
                'description' => 'Biaya Admin BSI',
                'is_public' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('settings')->whereIn('key', ['midtrans_admin_fee', 'bsi_admin_fee'])->delete();
    }
};
