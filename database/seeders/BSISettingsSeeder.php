<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Settings;

class BSISettingsSeeder extends Seeder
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
                'value' => 'true',
                'type' => 'boolean',
                'group' => 'bsi',
                'description' => 'Aktifkan pembayaran BSI',
                'is_public' => false
            ],
            [
                'key' => 'bsi_client_id',
                'value' => env('BSI_CLIENT_ID', ''),
                'type' => 'string',
                'group' => 'bsi',
                'description' => 'BSI Client ID',
                'is_public' => false
            ],
            [
                'key' => 'bsi_client_secret',
                'value' => env('BSI_CLIENT_SECRET', ''),
                'type' => 'string',
                'group' => 'bsi',
                'description' => 'BSI Client Secret',
                'is_public' => false
            ],
            [
                'key' => 'bsi_username',
                'value' => env('BSI_USERNAME', ''),
                'type' => 'string',
                'group' => 'bsi',
                'description' => 'BSI Username',
                'is_public' => false
            ],
            [
                'key' => 'bsi_password',
                'value' => env('BSI_PASSWORD', ''),
                'type' => 'string',
                'group' => 'bsi',
                'description' => 'BSI Password',
                'is_public' => false
            ],
            [
                'key' => 'bsi_base_url',
                'value' => env('BSI_BASE_URL', 'https://billing-bpi-dev.maja.id'),
                'type' => 'string',
                'group' => 'bsi',
                'description' => 'BSI Base URL',
                'is_public' => false
            ],
            [
                'key' => 'bsi_auth_url',
                'value' => env('BSI_AUTH_URL', 'https://account.makaramas.com/auth/realms/bpi-dev/protocol/openid-connect/token'),
                'type' => 'string',
                'group' => 'bsi',
                'description' => 'BSI Auth URL',
                'is_public' => false
            ],
            [
                'key' => 'bsi_admin_fee',
                'value' => '2500',
                'type' => 'number',
                'group' => 'bsi',
                'description' => 'Biaya Admin BSI',
                'is_public' => false
            ],
        ];

        foreach ($settings as $setting) {
            Settings::updateOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
