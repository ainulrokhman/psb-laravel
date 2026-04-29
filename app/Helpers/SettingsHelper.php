<?php

namespace App\Helpers;

use App\Models\Settings;

class SettingsHelper
{
    /**
     * Get application settings with fallback values
     */
    public static function getAppSettings()
    {
        return [
            'name' => Settings::get('app_name', 'PSB Online'),
            'description' => Settings::get('app_description', 'Sistem Pendaftaran Santri Baru Online'),
            'logo' => Settings::get('logo_url', '/assets/media/logo.png'),
            'favicon' => Settings::get('favicon_url', '/assets/media/favicon.ico'),
            'phone' => Settings::get('contact_phone', '081234567890'),
            'email' => Settings::get('contact_email', 'info@psb-online.com'),
            'address' => Settings::get('contact_address', 'Jl. Pendidikan No. 123, Jakarta'),
        ];
    }

    /**
     * Get theme settings
     */
    public static function getThemeSettings()
    {
        return [
            'sidebar_bg' => Settings::get('sidebar_bg', '#2C3E50'),
        ];
    }

    /**
     * Get payment settings
     */
    public static function getPaymentSettings()
    {
        return [
            'form_cost' => Settings::get('form_cost', 50000),
            'currency'  => Settings::get('currency', 'IDR'),
        ];
    }

    /**
     * Resolve the applicable registration form cost for a given user.
     *
     * Priority (highest to lowest):
     *   1. User is_free_registration flag  → 0
     *   2. User custom_form_cost           → custom amount
     *   3. Jenjang form_cost               → jenjang-specific amount
     *   4. Global form_cost setting        → fallback
     */
    public static function getFormCost(\App\Models\User $user): int
    {
        // Ensure jenjang relation is loaded (avoid N+1)
        if (!$user->relationLoaded('jenjang')) {
            $user->load('jenjang');
        }

        // Level 1: free flag per user
        if ($user->is_free_registration) {
            return 0;
        }

        // Level 2: custom nominal per user
        if (!is_null($user->custom_form_cost)) {
            return (int) $user->custom_form_cost;
        }

        // Level 3: per-jenjang cost (null-safe)
        if ($user->jenjang && !is_null($user->jenjang->form_cost)) {
            return (int) $user->jenjang->form_cost;
        }

        // Level 4: global setting fallback
        return (int) Settings::get('form_cost', 50000);
    }

    /**
     * Get Midtrans settings
     */
    public static function getMidtransSettings()
    {
        return [
            'enabled' => Settings::get('midtrans_enabled', true),
            'server_key' => Settings::get('midtrans_server_key', ''),
            'client_key' => Settings::get('midtrans_client_key', ''),
            'is_production' => Settings::get('midtrans_is_production', false),
            'is_sanitized' => Settings::get('midtrans_is_sanitized', true),
            'is_3ds' => Settings::get('midtrans_is_3ds', true),
            'merchant_id' => Settings::get('midtrans_merchant_id', ''),
            'webhook_url' => Settings::get('midtrans_webhook_url', ''),
        ];
    }

    /**
     * Get BSI settings
     */
    public static function getBSISettings()
    {
        return [
            'enabled' => Settings::get('bsi_enabled', true),
            'client_id' => Settings::get('bsi_client_id', config('services.bsi.client_id')),
            'client_secret' => Settings::get('bsi_client_secret', config('services.bsi.client_secret')),
            'username' => Settings::get('bsi_username', config('services.bsi.username')),
            'password' => Settings::get('bsi_password', config('services.bsi.password')),
            'base_url' => Settings::get('bsi_base_url', config('services.bsi.base_url', 'https://billing-bpi-dev.maja.id')),
            'auth_url' => Settings::get('bsi_auth_url', config('services.bsi.auth_url', 'https://account.makaramas.com/auth/realms/bpi-dev/protocol/openid-connect/token')),
        ];
    }

    /**
     * Check if BSI is enabled
     */
    public static function isBSIEnabled()
    {
        $settings = self::getBSISettings();
        // Cek enabled saja, karena credential bisa juga dari .env (BSIPaymentService handle fallback)
        // Tapi idealnya cek jika credential ada. Untuk simplifikasi switch on/off, cek enabled flag saja.
        return filter_var($settings['enabled'], FILTER_VALIDATE_BOOLEAN); 
    }

    /**
     * Check if Midtrans is enabled and properly configured
     */
    public static function isMidtransEnabled()
    {
        $settings = self::getMidtransSettings();
        return $settings['enabled'] &&
            !empty($settings['server_key']) &&
            !empty($settings['client_key']);
    }

    /**
     * Get Midtrans configuration for Midtrans SDK
     */
    public static function getMidtransConfig()
    {
        $settings = self::getMidtransSettings();

        return [
            'serverKey' => $settings['server_key'],
            'isProduction' => $settings['is_production'],
            'isSanitized' => $settings['is_sanitized'],
            'is3ds' => $settings['is_3ds'],
        ];
    }

    /**
     * Get registration settings
     */
    public static function getRegistrationSettings()
    {
        return [
            'start_date' => Settings::get('registration_start_date', '2024-01-01'),
            'end_date' => Settings::get('registration_end_date', '2024-12-31'),
            'max_registrations' => Settings::get('max_registrations', 500),
        ];
    }

    /**
     * Get WhatsApp settings
     */
    public static function getWhatsAppSettings()
    {
        return [
            'api_url' => Settings::get('whatsapp_api_url', 'https://api.whatsapp.com/send'),
            'api_key' => Settings::get('whatsapp_api_key', ''),
            'phone' => Settings::get('whatsapp_phone', '081234567890'),
        ];
    }

    /**
     * Get email settings
     */
    public static function getEmailSettings()
    {
        return [
            'smtp_host' => Settings::get('smtp_host', 'smtp.gmail.com'),
            'smtp_port' => Settings::get('smtp_port', 587),
            'smtp_username' => Settings::get('smtp_username', ''),
            'smtp_password' => Settings::get('smtp_password', ''),
        ];
    }

    /**
     * Get system settings
     */
    public static function getSystemSettings()
    {
        return [
            'maintenance_mode' => Settings::get('maintenance_mode', false),
            'debug_mode' => Settings::get('debug_mode', false),
            'session_timeout' => Settings::get('session_timeout', 120),
        ];
    }

    /**
     * Get notification settings
     */
    public static function getNotificationSettings()
    {
        return [
            'email_notifications' => Settings::get('email_notifications', true),
            'whatsapp_notifications' => Settings::get('whatsapp_notifications', true),
            'templates' => Settings::get('notification_templates', [
                'registration_success' => 'Pendaftaran berhasil! Silakan cek email untuk informasi selanjutnya.',
                'otp_sent' => 'Kode OTP telah dikirim ke nomor WhatsApp Anda.'
            ]),
        ];
    }

    /**
     * Check if registration is open
     */
    public static function isRegistrationOpen()
    {
        $startDate = Settings::get('registration_start_date', '2024-01-01');
        $endDate = Settings::get('registration_end_date', '2024-12-31');
        $now = now()->format('Y-m-d');

        return $now >= $startDate && $now <= $endDate;
    }

    /**
     * Check if maintenance mode is enabled
     */
    public static function isMaintenanceMode()
    {
        return Settings::get('maintenance_mode', false);
    }

    /**
     * Check if a specific payment channel is enabled
     */
    public static function isPaymentChannelEnabled($channel)
    {
        // For BSI, redirect to specific BSI checker
        if ($channel === 'bsi') {
            return self::isBSIEnabled();
        }
        
        // For generic payment channels
        return filter_var(Settings::get("payment_{$channel}_enabled", true), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Format currency
     */
    public static function formatCurrency($amount)
    {
        $currency = Settings::get('currency', 'IDR');
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }

    /**
     * Get admin fee based on provider
     */
    public static function getAdminFee($provider)
    {
        if ($provider === 'bsi') {
            return Settings::get('bsi_admin_fee', 2500);
        }
        // Default to midtrans/generic
        return Settings::get('midtrans_admin_fee', 4400); 
    }
}
