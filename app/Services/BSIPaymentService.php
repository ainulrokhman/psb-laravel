<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class BSIPaymentService
{
    private $baseUrl;
    private $authUrl;
    private $clientId;
    private $clientSecret;
    private $username;
    private $password;

    public function __construct()
    {
        // Load configuration from Database via SettingsHelper (with fallback to config/env)
        $settings = \App\Helpers\SettingsHelper::getBSISettings();

        $this->baseUrl = $settings['base_url'];
        $this->authUrl = $settings['auth_url'];
        $this->clientId = $settings['client_id'];
        $this->clientSecret = $settings['client_secret'];
        $this->username = $settings['username'];
        $this->password = $settings['password'];
    }

    /**
     * Get OpenID Access Token
     */
    public function getToken()
    {
        // Try to get valid token from cache
        if (Cache::has('bsi_access_token')) {
            return Cache::get('bsi_access_token');
        }

        try {
            $response = Http::asForm()->post($this->authUrl, [
                'grant_type' => 'password',
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'username' => $this->username,
                'password' => $this->password,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $accessToken = $data['access_token'];
                $expiresIn = $data['expires_in'] ?? 300; 

                // Cache token for slightly less than expiry time to be safe
                Cache::put('bsi_access_token', $accessToken, $expiresIn - 60);

                return $accessToken;
            }

            Log::error('BSI Auth Failed: ' . $response->body());
            return null;
        } catch (\Exception $e) {
            Log::error('BSI Auth Exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Create Invoice (Register VA)
     */
    public function createInvoice($tagihan, $user)
    {
        $token = $this->getToken();
        if (!$token) {
            throw new \Exception("Failed to get BSI Access Token");
        }

        $payload = [
            'name' => $user->full_name,
            'email' => $user->email ?? 'noreply@sekolah.id',
            'phone' => $user->phone ?? '080000000000',
            'amount' => (double) $tagihan->total_amount, // Ensure double
            'va' => $this->generateVANumber($user), // Logic for VA Number
            'number' => $tagihan->order_id, // Unique Invoice Number
            'date' => now()->format('Y-m-d H:i:s'),
            'activeDate' => now()->format('Y-m-d H:i:s'),
            'inactiveDate' => now()->addDays(1)->format('Y-m-d H:i:s'), // Expire in 1 day
            'openPayment' => false, // Fixed amount
            'items' => [
                [
                    'description' => $tagihan->item_name,
                    'qty' => 1,
                    'unitPrice' => (double) $tagihan->total_amount,
                    'amount' => (double) $tagihan->total_amount
                ]
            ],
            'attributes' => []
        ];

        try {
            $response = Http::withToken($token)
                ->post($this->baseUrl . '/api/v2/register', $payload);

            if ($response->successful()) {
                return $response->json();
            }

            Log::error('BSI Create Invoice Failed: ' . $response->body());
            throw new \Exception('Gagal membuat tagihan BSI: ' . $response->body());

        } catch (\Exception $e) {
            Log::error('BSI Create Invoice Exception: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Cancel Invoice
     */
    public function cancelInvoice($va, $invoiceNumber)
    {
        $token = $this->getToken();
        if (!$token) {
            throw new \Exception("Failed to get BSI Access Token");
        }

        $payload = [
            'va' => $va,
            'invoiceNumber' => $invoiceNumber
        ];

        try {
            $response = Http::withToken($token)
                ->post($this->baseUrl . '/api/v2/cancel', $payload);

            if ($response->successful()) {
                return $response->json();
            }

            Log::error('BSI Cancel Invoice Failed: ' . $response->body());
            throw new \Exception('Gagal membatalkan tagihan BSI: ' . $response->body());

        } catch (\Exception $e) {
            Log::error('BSI Cancel Invoice Exception: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Check Invoice Status (Inquiry)
     */
    public function checkStatus($va, $invoiceNumber, $amount)
    {
        $token = $this->getToken();
        if (!$token) {
            throw new \Exception("Failed to get BSI Access Token");
        }

        $payload = [
            'va' => $va,
            'invoiceNumber' => $invoiceNumber,
            'amount' => (double) $amount
        ];

        try {
            $response = Http::withToken($token)
                ->post($this->baseUrl . '/api/v2/inquiry', $payload);

            if ($response->successful()) {
                return $response->json();
            }

            Log::error('BSI Inquiry Failed: ' . $response->body());
            return null;

        } catch (\Exception $e) {
            Log::error('BSI Inquiry Exception: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Generate VA Number logic (KKTTUID Format)
     * Format: [Prefix Bank 4] + [Kode Jenjang 2] + [Tahun Daftar 2] + [User ID 5]
     * Total: 13 Digits (Shortened VA)
     * 
     * Example: 
     * Prefix: 8000
     * Jenjang SD (10): 10
     * Tahun 2025: 25
     * User ID 123: 00123
     * Result: 8000102500123
     */
    private function generateVANumber($user)
    {
        // 1. Cek apakah user sudah punya Static VA (agar tidak berubah jika jenjang berganti)
        if (!empty($user->bsi_va_number)) {
            return $user->bsi_va_number;
        }

        // 2. Jika belum, generate baru (Logic KKTTUID)
        $prefix = '800';

        // Kode Jenjang (2 digit)
        // Ambil dari user->jenjang->kode atau default '00'
        $kodeJenjang = '00';
        if ($user->jenjang) {
            $kode = $user->jenjang->kode;
            if (!empty($kode)) {
                $kodeJenjang = str_pad((string)$kode, 2, '0', STR_PAD_LEFT);
            } else {
                // Fallback ID jenjang jika kode kosong
                $kodeJenjang = str_pad((string)$user->jenjang->id, 2, '0', STR_PAD_LEFT);
            }
        }
        $kodeJenjang = substr($kodeJenjang, 0, 2);

        // Tahun Daftar (2 digit)
        $year = $user->created_at ? $user->created_at->format('y') : now()->format('y');

        // User ID (5 digit) - Total length 13 digits
        $userId = str_pad((string)$user->id, 5, '0', STR_PAD_LEFT);

        // Combine
        $vaNumber = $prefix . $kodeJenjang . $year . $userId;

        // 3. Simpan ke database agar permanen
        try {
            $user->bsi_va_number = $vaNumber;
            // Gunakan quiet save agar tidak trigger event lain jika ada
            $user->saveQuietly(); 
        } catch (\Exception $e) {
            Log::error('Failed to save BSI VA Number to User: ' . $e->getMessage());
            // Lanjut return generated VA meski gagal simpan (fail safe)
        }

        return $vaNumber;
    }
}
