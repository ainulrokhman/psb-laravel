<?php

namespace App\Services\WhatsApp\Contracts;

/**
 * Contract untuk komunikasi HTTP ke server go-whatsapp-web-multidevice.
 * Implementasi tidak boleh tahu tentang message content atau phone formatting.
 *
 * @see \App\Services\WhatsApp\WhatsAppClient
 */
interface WhatsAppClientContract
{
    /**
     * Kirim POST request ke endpoint API WhatsApp.
     *
     * @param string $endpoint  Path endpoint (contoh: '/send/message')
     * @param array  $payload   Body request
     * @return array{success: bool, data?: array, error?: string, status_code?: int}
     */
    public function post(string $endpoint, array $payload): array;

    /**
     * Kirim GET request ke endpoint API WhatsApp.
     *
     * @param string $endpoint  Path endpoint (contoh: '/user/check')
     * @param array  $params    Query parameters
     * @return array{success: bool, data?: array, error?: string, status_code?: int}
     */
    public function get(string $endpoint, array $params = []): array;
}
