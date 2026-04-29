<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Settings;

class MidtransSettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $midtransSettings = [
            [
                'key' => 'midtrans_enabled',
                'value' => 'true',
                'type' => 'boolean',
                'group' => 'midtrans',
                'description' => 'Aktifkan pembayaran Midtrans',
                'is_public' => false
            ],
            [
                'key' => 'midtrans_server_key',
                'value' => '',
                'type' => 'string',
                'group' => 'midtrans',
                'description' => 'Midtrans Server Key',
                'is_public' => false
            ],
            [
                'key' => 'midtrans_client_key',
                'value' => '',
                'type' => 'string',
                'group' => 'midtrans',
                'description' => 'Midtrans Client Key',
                'is_public' => true
            ],
            [
                'key' => 'midtrans_is_production',
                'value' => 'false',
                'type' => 'boolean',
                'group' => 'midtrans',
                'description' => 'Mode Production Midtrans',
                'is_public' => false
            ],
            [
                'key' => 'midtrans_is_sanitized',
                'value' => 'true',
                'type' => 'boolean',
                'group' => 'midtrans',
                'description' => 'Sanitize Midtrans',
                'is_public' => false
            ],
            [
                'key' => 'midtrans_is_3ds',
                'value' => 'true',
                'type' => 'boolean',
                'group' => 'midtrans',
                'description' => 'Aktifkan 3DS Midtrans',
                'is_public' => false
            ],
            [
                'key' => 'midtrans_merchant_id',
                'value' => '',
                'type' => 'string',
                'group' => 'midtrans',
                'description' => 'Merchant ID Midtrans',
                'is_public' => false
            ],
            [
                'key' => 'midtrans_webhook_url',
                'value' => '',
                'type' => 'string',
                'group' => 'midtrans',
                'description' => 'Webhook URL Midtrans',
                'is_public' => false
            ],
            [
                'key' => 'midtrans_admin_fee',
                'value' => '4400',
                'type' => 'number',
                'group' => 'midtrans',
                'description' => 'Biaya Admin Midtrans',
                'is_public' => false
            ],
        ];

        foreach ($midtransSettings as $setting) {
            Settings::updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
