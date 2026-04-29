<?php

namespace App\Services\WhatsApp;

use App\Models\User;
use App\Services\WhatsApp\Contracts\PhoneFormatterContract;
use App\Services\WhatsApp\Contracts\WhatsAppClientContract;
use Illuminate\Support\Facades\Log;

/**
 * Service khusus untuk fitur WhatsApp Blast.
 * Tanggung jawab: cek koneksi device, cek validitas nomor, kirim pesan blast.
 *
 * Tidak tahu tentang template pesan atau registrasi/payment.
 * @see \App\Services\WhatsAppBroadcastService untuk notifikasi.
 */
class WhatsAppBlastService
{
    public function __construct(
        private readonly WhatsAppClientContract $client,
        private readonly PhoneFormatterContract $formatter,
    ) {}

    /**
     * Cek status koneksi device WhatsApp.
     * Berguna untuk memvalidasi sesi sebelum menjalankan blast massal.
     */
    public function checkDeviceStatus(): array
    {
        $response = $this->client->get('/app/status');

        if ($response['success']) {
            $data = $response['data'] ?? [];

            return [
                'success'      => true,
                'is_connected' => $data['results']['is_connected'] ?? false,
                'is_logged_in' => $data['results']['is_logged_in'] ?? false,
                'device_id'    => $data['results']['device_id'] ?? null,
                'code'         => $data['code'] ?? '',
                'message'      => $data['message'] ?? '',
            ];
        }

        return [
            'success'      => false,
            'is_connected' => false,
            'is_logged_in' => false,
            'message'      => $response['error'] ?? 'Gagal mengecek status device',
        ];
    }

    /**
     * Cek apakah nomor terdaftar di WhatsApp.
     * Menggunakan format plain (tanpa @s.whatsapp.net) sesuai spesifikasi /user/check.
     */
    public function checkWhatsAppNumber(string $phone): array
    {
        $plainPhone = $this->formatter->forCheck($phone);

        $response = $this->client->get('/user/check', ['phone' => $plainPhone]);

        if ($response['success']) {
            $data         = $response['data'] ?? [];
            $isOnWhatsApp = $data['results']['is_on_whatsapp'] ?? false;
            $code         = $data['code'] ?? '';

            return [
                'is_valid'    => ($code === 'SUCCESS' && $isOnWhatsApp),
                'is_whatsapp' => $isOnWhatsApp,
                'message'     => $data['message'] ?? 'Nomor WhatsApp valid',
            ];
        }

        Log::warning('[WhatsAppBlastService] Number check failed', [
            'phone'    => $phone,
            'response' => $response,
        ]);

        return [
            'is_valid'    => false,
            'is_whatsapp' => false,
            'message'     => $response['error'] ?? 'Gagal mengecek nomor WhatsApp',
        ];
    }

    /**
     * Kirim pesan blast ke satu user.
     * Phone formatting (raw → @s.whatsapp.net) dilakukan di sini.
     *
     * @param array $options  Optional: ['reply_message_id', 'mentions', 'is_forwarded', 'duration']
     */
    public function sendBlastMessage(User $user, string $message, array $options = []): array
    {
        $phone = $this->formatter->forSend($user->phone);

        return $this->send($phone, $message, $options);
    }

    /**
     * Kirim pesan ke phone yang sudah diformat (dipakai oleh OtpService & internal).
     *
     * @param string $rawPhone  Nomor mentah dalam format apapun
     */
    public function sendToRawPhone(string $rawPhone, string $message, array $options = []): array
    {
        $phone = $this->formatter->forSend($rawPhone);

        return $this->send($phone, $message, $options);
    }

    /**
     * Internal: kirim pesan ke phone yang sudah diformat lengkap.
     *
     * @param string $phone  Full formatted: "628xxx@s.whatsapp.net"
     */
    private function send(string $phone, string $message, array $options = []): array
    {
        $payload = [
            'phone'   => $phone,
            'message' => $message,
        ];

        // Hanya sertakan field opsional jika ada nilainya
        if (!empty($options['reply_message_id'])) {
            $payload['reply_message_id'] = $options['reply_message_id'];
        }

        if (!empty($options['is_forwarded'])) {
            $payload['is_forwarded'] = true;
        }

        if (!empty($options['duration'])) {
            $payload['duration'] = (int) $options['duration'];
        }

        if (!empty($options['mentions']) && is_array($options['mentions'])) {
            $payload['mentions'] = $options['mentions'];
        }

        $response = $this->client->post('/send/message', $payload);

        if (!$response['success']) {
            Log::error('[WhatsAppBlastService] Send failed', [
                'phone'    => $phone,
                'response' => $response,
            ]);

            return [
                'success' => false,
                'message' => 'Gagal mengirim pesan',
                'error'   => $response['error'] ?? 'Unknown error',
            ];
        }

        return [
            'success' => true,
            'message' => 'Pesan berhasil dikirim',
            'data'    => $response['data'] ?? [],
        ];
    }
}
