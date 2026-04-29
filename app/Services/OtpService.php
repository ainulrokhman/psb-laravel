<?php

namespace App\Services;

use App\Models\Otp;
use App\Services\WhatsAppBroadcastService;
use Illuminate\Support\Facades\Log;

class OtpService
{
    public function __construct(
        private readonly WhatsAppBroadcastService $waService,
    ) {}

    /**
     * Send OTP to phone number via WhatsApp
     */
    public function sendOtp(string $phone, string $type = Otp::TYPE_REGISTRATION): array
    {
        try {
            // Create OTP record (invalidates previous unverified OTPs automatically)
            $otp = Otp::createForPhone($phone, $type);

            // Create OTP message
            $message = $this->createOtpMessage($otp->otp_code, $type);

            // Delegate sending to WhatsAppBroadcastService (handles X-Device-Id + auth)
            $response = $this->waService->sendOtpMessage($phone, $message);

            if ($response['success']) {
                Log::info('OTP sent successfully via WhatsApp', [
                    'phone'      => $phone,
                    'type'       => $type,
                    'otp_id'     => $otp->id,
                    'expires_at' => $otp->expires_at->format('Y-m-d H:i:s'),
                ]);

                return [
                    'success'    => true,
                    'message'    => 'OTP berhasil dikirim ke WhatsApp Anda',
                    'otp_id'     => $otp->id,
                    'expires_at' => $otp->expires_at->format('Y-m-d H:i:s'),
                ];
            } else {
                // Delete the OTP record if sending failed
                $otp->delete();

                $errorMessage = 'Gagal mengirim OTP. Silakan coba lagi.';
                if (!empty($response['error'])) {
                    $errorMessage .= ' — ' . $response['error'];
                }

                Log::warning('OTP send failed', [
                    'phone'    => $phone,
                    'type'     => $type,
                    'response' => $response,
                ]);

                return [
                    'success' => false,
                    'message' => $errorMessage,
                    'error'   => $response['error'] ?? 'Unknown error',
                ];
            }
        } catch (\Exception $e) {
            Log::error('OTP sending exception', [
                'phone' => $phone,
                'type'  => $type,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengirim OTP',
                'error'   => $e->getMessage(),
            ];
        }
    }

    /**
     * Verify OTP code
     */
    public function verifyOtp(string $phone, string $otpCode, string $type = Otp::TYPE_REGISTRATION): array
    {
        try {
            $otp = Otp::verify($phone, $otpCode, $type);

            if ($otp) {
                return [
                    'success' => true,
                    'message' => 'OTP berhasil diverifikasi',
                    'otp'     => $otp,
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'OTP tidak valid atau sudah expired',
                ];
            }
        } catch (\Exception $e) {
            Log::error('OTP verification failed', [
                'phone'    => $phone,
                'otp_code' => $otpCode,
                'type'     => $type,
                'error'    => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat verifikasi OTP',
                'error'   => $e->getMessage(),
            ];
        }
    }

    /**
     * Resend OTP (rate-limited: 1 menit per nomor per type)
     */
    public function resendOtp(string $phone, string $type = Otp::TYPE_REGISTRATION): array
    {
        // Check if there's a recent OTP request (within 1 minute)
        $recentOtp = Otp::where('phone', $phone)
            ->where('type', $type)
            ->where('created_at', '>', now()->subMinute())
            ->first();

        if ($recentOtp) {
            return [
                'success' => false,
                'message' => 'Tunggu 1 menit sebelum meminta OTP lagi',
            ];
        }

        return $this->sendOtp($phone, $type);
    }

    /**
     * Create OTP message based on type.
     * Semua type yang digunakan di controller harus terdaftar di sini.
     */
    private function createOtpMessage(string $otpCode, string $type): string
    {
        $expiry = "Kode ini berlaku selama 5 menit.\nJangan bagikan kode ini kepada siapapun.\n\nTerima kasih!";

        $messages = [
            Otp::TYPE_REGISTRATION   => "🔐 *Kode Verifikasi Pendaftaran*\n\nKode OTP Anda: *{$otpCode}*\n\n{$expiry}",
            Otp::TYPE_LOGIN          => "🔐 *Kode Verifikasi Login*\n\nKode OTP Anda: *{$otpCode}*\n\n{$expiry}",
            Otp::TYPE_FORGOT_PIN     => "🔐 *Kode Reset PIN*\n\nKode OTP Anda: *{$otpCode}*\n\n{$expiry}",
            Otp::TYPE_PASSWORD_RESET => "🔐 *Kode Reset Password*\n\nKode OTP Anda: *{$otpCode}*\n\n{$expiry}",
        ];

        // Fallback ke template registration jika type tidak dikenal
        return $messages[$type] ?? $messages[Otp::TYPE_REGISTRATION];
    }

    /**
     * Clean up expired OTPs
     */
    public function cleanupExpiredOtps(): int
    {
        return Otp::cleanupExpired();
    }
}
