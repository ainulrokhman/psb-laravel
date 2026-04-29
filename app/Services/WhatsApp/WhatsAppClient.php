<?php

namespace App\Services\WhatsApp;

use App\Services\WhatsApp\Contracts\WhatsAppClientContract;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Implementasi HTTP client untuk go-whatsapp-web-multidevice API.
 * Satu-satunya class yang tahu tentang autentikasi, headers, dan URL API.
 * Tidak tahu tentang isi pesan atau format nomor telepon.
 */
class WhatsAppClient implements WhatsAppClientContract
{
    public function __construct(
        private readonly string $apiUrl,
        private readonly int    $timeout,
        private readonly string $username,
        private readonly string $password,
        private readonly string $authType,
        private readonly string $deviceId,
    ) {}

    /**
     * {@inheritdoc}
     */
    public function post(string $endpoint, array $payload): array
    {
        try {
            $response = $this->buildClient()->post(
                rtrim($this->apiUrl, '/') . $endpoint,
                $payload
            );

            return $this->parseResponse($response, $endpoint);
        } catch (\Exception $e) {
            Log::error("[WhatsAppClient] POST {$endpoint} exception", [
                'message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error'   => $e->getMessage(),
            ];
        }
    }

    /**
     * {@inheritdoc}
     */
    public function get(string $endpoint, array $params = []): array
    {
        try {
            $response = $this->buildClient()->get(
                rtrim($this->apiUrl, '/') . $endpoint,
                $params
            );

            return $this->parseResponse($response, $endpoint);
        } catch (\Exception $e) {
            Log::error("[WhatsAppClient] GET {$endpoint} exception", [
                'message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error'   => $e->getMessage(),
            ];
        }
    }

    /**
     * Bangun HTTP client dengan semua header dan auth yang diperlukan.
     * Ini adalah satu-satunya tempat di seluruh project yang mengatur header X-Device-Id.
     *
     * @return \Illuminate\Http\Client\PendingRequest
     */
    private function buildClient()
    {
        $headers = [
            'Content-Type' => 'application/json',
            'Accept'       => 'application/json',
        ];

        // X-Device-Id wajib untuk multi-device mode (API v8+)
        if (!empty($this->deviceId)) {
            $headers['X-Device-Id'] = $this->deviceId;
        }

        $client = Http::withHeaders($headers)->timeout($this->timeout);

        if ($this->authType === 'basic' && $this->username && $this->password) {
            $client = $client->withBasicAuth($this->username, $this->password);
        } elseif ($this->authType === 'bearer' && $this->password) {
            $client = $client->withToken($this->password);
        }

        return $client;
    }

    /**
     * Parse respons HTTP menjadi array standar.
     *
     * @param  \Illuminate\Http\Client\Response $response
     */
    private function parseResponse($response, string $endpoint): array
    {
        if ($response->successful()) {
            return [
                'success' => true,
                'data'    => $response->json(),
            ];
        }

        $errorJson = $response->json();

        Log::warning("[WhatsAppClient] {$endpoint} returned {$response->status()}", [
            'status_code' => $response->status(),
            'response'    => $errorJson,
        ]);

        return [
            'success'     => false,
            'error'       => $errorJson['message'] ?? $response->body(),
            'status_code' => $response->status(),
            'error_json'  => $errorJson,
        ];
    }
}
