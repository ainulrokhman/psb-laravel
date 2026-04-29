<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Settings;

class SettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $settings = [
            // General Settings
            [
                'key' => 'app_name',
                'value' => 'PSB Online',
                'type' => 'string',
                'group' => 'general',
                'description' => 'Nama aplikasi',
                'is_public' => true
            ],
            [
                'key' => 'app_description',
                'value' => 'Sistem Pendaftaran Santri Baru Online',
                'type' => 'string',
                'group' => 'general',
                'description' => 'Deskripsi aplikasi',
                'is_public' => true
            ],
            [
                'key' => 'contact_phone',
                'value' => '081234567890',
                'type' => 'string',
                'group' => 'general',
                'description' => 'Nomor telepon kontak',
                'is_public' => true
            ],
            [
                'key' => 'contact_email',
                'value' => 'info@psb-online.com',
                'type' => 'string',
                'group' => 'general',
                'description' => 'Email kontak',
                'is_public' => true
            ],
            [
                'key' => 'contact_address',
                'value' => 'Jl. Pendidikan No. 123, Jakarta',
                'type' => 'string',
                'group' => 'general',
                'description' => 'Alamat kontak',
                'is_public' => true
            ],

            // Theme Settings
            [
                'key' => 'sidebar_bg',
                'value' => '#0d095c',
                'type' => 'string',
                'group' => 'theme',
                'description' => 'Warna background sidebar',
                'is_public' => true
            ],
            [
                'key' => 'logo_url',
                'value' => '/assets/media/logo.png',
                'type' => 'string',
                'group' => 'theme',
                'description' => 'URL logo aplikasi',
                'is_public' => true
            ],
            [
                'key' => 'favicon_url',
                'value' => '/assets/media/favicon.ico',
                'type' => 'string',
                'group' => 'theme',
                'description' => 'URL favicon',
                'is_public' => true
            ],

            // Payment Settings
            [
                'key' => 'form_cost',
                'value' => '50000',
                'type' => 'number',
                'group' => 'payment',
                'description' => 'Biaya formulir pendaftaran',
                'is_public' => true
            ],
            [
                'key' => 'currency',
                'value' => 'IDR',
                'type' => 'string',
                'group' => 'payment',
                'description' => 'Mata uang',
                'is_public' => true
            ],

            // Midtrans Settings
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

            // Registration Settings
            [
                'key' => 'registration_start_date',
                'value' => '2024-01-01',
                'type' => 'string',
                'group' => 'registration',
                'description' => 'Tanggal mulai pendaftaran',
                'is_public' => true
            ],
            [
                'key' => 'registration_end_date',
                'value' => '2024-12-31',
                'type' => 'string',
                'group' => 'registration',
                'description' => 'Tanggal berakhir pendaftaran',
                'is_public' => true
            ],
            [
                'key' => 'max_registrations',
                'value' => '500',
                'type' => 'number',
                'group' => 'registration',
                'description' => 'Maksimal jumlah pendaftar',
                'is_public' => true
            ],

            // WhatsApp Settings
            [
                'key' => 'whatsapp_api_url',
                'value' => 'https://api.whatsapp.com/send',
                'type' => 'string',
                'group' => 'whatsapp',
                'description' => 'URL API WhatsApp',
                'is_public' => false
            ],
            [
                'key' => 'whatsapp_api_key',
                'value' => '',
                'type' => 'string',
                'group' => 'whatsapp',
                'description' => 'API Key WhatsApp',
                'is_public' => false
            ],
            [
                'key' => 'whatsapp_phone',
                'value' => '081234567890',
                'type' => 'string',
                'group' => 'whatsapp',
                'description' => 'Nomor WhatsApp admin',
                'is_public' => true
            ],

            // Email Settings
            [
                'key' => 'smtp_host',
                'value' => 'smtp.gmail.com',
                'type' => 'string',
                'group' => 'email',
                'description' => 'SMTP Host',
                'is_public' => false
            ],
            [
                'key' => 'smtp_port',
                'value' => '587',
                'type' => 'number',
                'group' => 'email',
                'description' => 'SMTP Port',
                'is_public' => false
            ],
            [
                'key' => 'smtp_username',
                'value' => '',
                'type' => 'string',
                'group' => 'email',
                'description' => 'SMTP Username',
                'is_public' => false
            ],
            [
                'key' => 'smtp_password',
                'value' => '',
                'type' => 'string',
                'group' => 'email',
                'description' => 'SMTP Password',
                'is_public' => false
            ],

            // System Settings
            [
                'key' => 'maintenance_mode',
                'value' => 'false',
                'type' => 'boolean',
                'group' => 'system',
                'description' => 'Mode maintenance',
                'is_public' => false
            ],
            [
                'key' => 'debug_mode',
                'value' => 'false',
                'type' => 'boolean',
                'group' => 'system',
                'description' => 'Mode debug',
                'is_public' => false
            ],
            [
                'key' => 'session_timeout',
                'value' => '120',
                'type' => 'number',
                'group' => 'system',
                'description' => 'Timeout session dalam menit',
                'is_public' => false
            ],

            // Notification Settings
            [
                'key' => 'email_notifications',
                'value' => 'true',
                'type' => 'boolean',
                'group' => 'notification',
                'description' => 'Aktifkan notifikasi email',
                'is_public' => false
            ],
            [
                'key' => 'whatsapp_notifications',
                'value' => 'true',
                'type' => 'boolean',
                'group' => 'notification',
                'description' => 'Aktifkan notifikasi WhatsApp',
                'is_public' => false
            ],
            [
                'key' => 'notification_templates',
                'value' => '{"registration_success": "Pendaftaran berhasil! Silakan cek email untuk informasi selanjutnya.", "otp_sent": "Kode OTP telah dikirim ke nomor WhatsApp Anda."}',
                'type' => 'json',
                'group' => 'notification',
                'description' => 'Template notifikasi',
                'is_public' => false
            ]
        ];

        foreach ($settings as $setting) {
            Settings::create($setting);
        }
    }
}
