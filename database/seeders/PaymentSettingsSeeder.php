<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PaymentSettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $settings = [
            // BSI Settings
            [
                'key' => 'bsi_enabled',
                'value' => 'false',
                'type' => 'boolean',
                'group' => 'bsi',
                'description' => 'Aktifkan Pembayaran BSI',
                'is_public' => 0
            ],
            [
                'key' => 'bsi_client_id',
                'value' => '',
                'type' => 'string',
                'group' => 'bsi',
                'description' => 'BSI Client ID',
                'is_public' => 0
            ],
            [
                'key' => 'bsi_client_secret',
                'value' => '',
                'type' => 'string',
                'group' => 'bsi',
                'description' => 'BSI Client Secret',
                'is_public' => 0
            ],
            [
                'key' => 'bsi_username',
                'value' => '',
                'type' => 'string',
                'group' => 'bsi',
                'description' => 'BSI Username',
                'is_public' => 0
            ],
            [
                'key' => 'bsi_password',
                'value' => '',
                'type' => 'string',
                'group' => 'bsi',
                'description' => 'BSI Password',
                'is_public' => 0
            ],
            [
                'key' => 'bsi_base_url',
                'value' => 'https://billing-bpi-dev.maja.id',
                'type' => 'string',
                'group' => 'bsi',
                'description' => 'BSI Base URL',
                'is_public' => 0
            ],
            [
                'key' => 'bsi_auth_url',
                'value' => 'https://account.makaramas.com/auth/realms/bpi-dev/protocol/openid-connect/token',
                'type' => 'string',
                'group' => 'bsi',
                'description' => 'BSI Auth URL',
                'is_public' => 0
            ],

            // Payment Channel Toggles
            [
                'key' => 'payment_mandiri_enabled',
                'value' => 'true',
                'type' => 'boolean',
                'group' => 'payment',
                'description' => 'Aktifkan Pembayaran Mandiri (VA)',
                'is_public' => 0
            ],
            [
                'key' => 'payment_bni_enabled',
                'value' => 'true',
                'type' => 'boolean',
                'group' => 'payment',
                'description' => 'Aktifkan Pembayaran BNI',
                'is_public' => 0
            ],
            [
                'key' => 'payment_bri_enabled',
                'value' => 'true',
                'type' => 'boolean',
                'group' => 'payment',
                'description' => 'Aktifkan Pembayaran BRI',
                'is_public' => 0
            ],
            [
                'key' => 'payment_permata_enabled',
                'value' => 'true',
                'type' => 'boolean',
                'group' => 'payment',
                'description' => 'Aktifkan Pembayaran Permata',
                'is_public' => 0
            ],
            [
                'key' => 'payment_other_enabled',
                'value' => 'true',
                'type' => 'boolean',
                'group' => 'payment',
                'description' => 'Aktifkan Pembayaran Bank Lainnya',
                'is_public' => 0
            ],
        ];

        foreach ($settings as $setting) {
            DB::table('settings')->updateOrInsert(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
