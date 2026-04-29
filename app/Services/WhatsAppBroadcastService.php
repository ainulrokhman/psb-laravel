<?php

namespace App\Services;

use App\Models\User;
use App\Models\MessageTemplate;
use App\Services\WhatsApp\Contracts\PhoneFormatterContract;
use App\Services\WhatsApp\Contracts\WhatsAppClientContract;
use App\Models\BayaJenis;
use Illuminate\Support\Facades\Log;

/**
 * Service untuk mengirim notifikasi WhatsApp (registrasi, survey, pembayaran, OTP).
 *
 * Tanggung jawab: membangun konten pesan dari template dan mengirimnya.
 * Tidak tahu tentang HTTP auth, headers, atau format nomor telepon secara detail.
 *
 * @see \App\Services\WhatsApp\WhatsAppBlastService untuk fitur blast/checking.
 */
class WhatsAppBroadcastService
{
    public function __construct(
        private readonly WhatsAppClientContract  $client,
        private readonly PhoneFormatterContract  $formatter,
    ) {}

    // ─────────────────────────────────────────────────────────────
    // PUBLIC ENTRY POINTS
    // ─────────────────────────────────────────────────────────────

    /**
     * Kirim notifikasi registrasi berhasil
     */
    public function sendRegistrationSuccess(User $user): array
    {
        try {
            $message = $this->getMessageFromTemplate(MessageTemplate::TYPE_REGISTRATION, $user);
            return $this->sendToUser($user, $message);
        } catch (\Exception $e) {
            Log::error('[WhatsAppBroadcastService] Registration notification failed', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Kirim notifikasi survey selesai
     */
    public function sendSurveyCompletion(User $user): array
    {
        try {
            $message = $this->getMessageFromTemplate(MessageTemplate::TYPE_SURVEY, $user);
            return $this->sendToUser($user, $message);
        } catch (\Exception $e) {
            Log::error('[WhatsAppBroadcastService] Survey notification failed', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Kirim notifikasi konfirmasi pembayaran
     */
    public function sendPaymentConfirmation(User $user, $tagihan, string $type): array
    {
        try {
            $message = $this->getPaymentConfirmationFromTemplate($user, $tagihan, $type);
            return $this->sendToUser($user, $message);
        } catch (\Exception $e) {
            Log::error('[WhatsAppBroadcastService] Payment notification failed', [
                'user_id'  => $user->id,
                'order_id' => $tagihan->order_id ?? null,
                'type'     => $type,
                'error'    => $e->getMessage(),
            ]);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Kirim pesan OTP.
     * Entry point untuk OtpService agar tidak bergantung ke WhatsAppClient langsung.
     */
    public function sendOtpMessage(string $rawPhone, string $message): array
    {
        return $this->sendToPhone($rawPhone, $message);
    }

    /**
     * Kirim pesan blast ke satu user.
     * Entry point untuk WhatsAppBlastSimpleJob (backward compatibility).
     *
     * @deprecated Gunakan WhatsAppBlastService::sendBlastMessage() untuk code baru.
     */
    public function sendBlastMessage(User $user, string $message): array
    {
        return $this->sendToUser($user, $message);
    }

    /**
     * Cek nomor WhatsApp.
     * @deprecated Gunakan WhatsAppBlastService::checkWhatsAppNumber() untuk code baru.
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

        return [
            'is_valid'    => false,
            'is_whatsapp' => false,
            'message'     => $response['error'] ?? 'Gagal mengecek nomor WhatsApp',
        ];
    }

    /**
     * Cek status koneksi device.
     * @deprecated Gunakan WhatsAppBlastService::checkDeviceStatus() untuk code baru.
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

    // ─────────────────────────────────────────────────────────────
    // INTERNAL SEND HELPERS
    // ─────────────────────────────────────────────────────────────

    /**
     * Kirim pesan ke user — format phone dari user->phone
     */
    private function sendToUser(User $user, string $message): array
    {
        return $this->sendToPhone($user->phone, $message);
    }

    /**
     * Kirim pesan ke phone mentah (format apapun) — delegate ke WhatsAppClient
     */
    private function sendToPhone(string $rawPhone, string $message): array
    {
        $phone = $this->formatter->forSend($rawPhone);

        $response = $this->client->post('/send/message', [
            'phone'   => $phone,
            'message' => $message,
        ]);

        if (!$response['success']) {
            Log::error('[WhatsAppBroadcastService] Send failed', [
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

    // ─────────────────────────────────────────────────────────────
    // MESSAGE BUILDERS
    // ─────────────────────────────────────────────────────────────

    private function getMessageFromTemplate(string $type, User $user): string
    {
        try {
            $template = MessageTemplate::getActiveByType($type, $user->jenjang_id);

            if ($template) {
                $data = $this->prepareTemplateData($type, $user);
                return $template->replaceVariables($data);
            }
        } catch (\Exception $e) {
            // Template not found, fallback ke default
        }

        return $this->getDefaultMessage($type, $user);
    }

    private function getPaymentConfirmationFromTemplate(User $user, $tagihan, string $type): string
    {
        try {
            $templateName = $this->getPaymentTemplateName($type);

            // Priority 1: template spesifik jenjang
            if ($user->jenjang_id) {
                $template = MessageTemplate::where('name', $templateName)
                    ->where('jenjang_id', $user->jenjang_id)
                    ->where('is_active', true)
                    ->first();

                if ($template) {
                    return $template->replaceVariables(
                        $this->preparePaymentTemplateData($user, $tagihan, $type)
                    );
                }
            }

            // Priority 2: template default (jenjang_id = NULL)
            $template = MessageTemplate::where('name', $templateName)
                ->whereNull('jenjang_id')
                ->where('is_active', true)
                ->first();

            if ($template) {
                return $template->replaceVariables(
                    $this->preparePaymentTemplateData($user, $tagihan, $type)
                );
            }
        } catch (\Exception $e) {
            // Fallback ke hardcoded message
        }

        return $this->getPaymentConfirmationMessage($user, $tagihan, $type);
    }

    private function prepareTemplateData(string $type, User $user): array
    {
        $user->load(['jenjang', 'kategori']);

        $data = [
            'user_name'   => $user->full_name,
            'user_phone'  => $user->phone,
            'website_url' => config('app.url'),
            'user_jenjang' => $user->jenjang?->name ?? '-',
            'user_kategori' => $user->kategori?->name ?? '-',
        ];

        switch ($type) {
            case MessageTemplate::TYPE_REGISTRATION:
                $data['login_pin']    = '123456';
                $data['billing_info'] = $this->getBillingInformation($user);
                $data['payment_info'] = $this->getPaymentInstructions();
                break;

            case MessageTemplate::TYPE_SURVEY:
                $data['exam_info']    = $this->getExamInformation($user);
                $data['next_steps']   = $this->getNextStepsAfterSurvey();
                $data['contact_info'] = "• Admin PSB: Hubungi nomor ini untuk bantuan\n• Website: " . config('app.url');
                break;
        }

        return $data;
    }

    private function preparePaymentTemplateData(User $user, $tagihan, string $type): array
    {
        return [
            'user_name'       => $user->full_name,
            'order_id'        => $tagihan->order_id ?? 'N/A',
            'item_name'       => $tagihan->item_name ?? 'N/A',
            'amount'          => 'Rp ' . number_format($tagihan->total_amount ?? 0, 0, ',', '.'),
            'payment_time'    => now()->format('d/m/Y H:i:s'),
            'payment_method'  => $tagihan->payment_type ?? 'Transfer Bank',
        ];
    }

    private function getDefaultMessage(string $type, User $user): string
    {
        return match ($type) {
            MessageTemplate::TYPE_REGISTRATION => $this->createRegistrationSuccessMessage($user),
            MessageTemplate::TYPE_SURVEY       => $this->createSurveyCompletionMessage($user),
            default                            => "Halo {$user->full_name}, terima kasih atas pengiriman Anda.",
        };
    }

    private function getPaymentTemplateName(string $type): string
    {
        return match ($type) {
            'success' => 'Payment Success - Default',
            'failed'  => 'Payment Failed - Default',
            'expired' => 'Payment Expired - Default',
            default   => 'Payment Success - Default',
        };
    }

    // ─────────────────────────────────────────────────────────────
    // DEFAULT MESSAGE TEMPLATES (fallback jika tidak ada di DB)
    // ─────────────────────────────────────────────────────────────

    private function createRegistrationSuccessMessage(User $user): string
    {
        $billingInfo = $this->getBillingInformation($user);
        $paymentInfo = $this->getPaymentInstructions();

        return "🎉 *SELAMAT! REGISTRASI BERHASIL* 🎉\n\n" .
            "Halo *{$user->full_name}*,\n\n" .
            "Terima kasih telah mendaftar di PSB Online. Berikut informasi penting untuk Anda:\n\n" .
            "🔐 *INFORMASI LOGIN*\n• Nomor HP: *{$user->phone}*\n• PIN: *123456* (default)\n• Website: " . config('app.url') . "\n\n" .
            "💰 *INFORMASI TAGIHAN*\n{$billingInfo}\n" .
            "💳 *CARA PEMBAYARAN*\n{$paymentInfo}\n" .
            "📱 *LANGKAH SELANJUTNYA*\n1. Login ke website\n2. Lengkapi biodata santri dan wali\n3. Isi formulir keuangan\n4. Lakukan pembayaran\n\n" .
            "Selamat bergabung! 🙏";
    }

    private function createSurveyCompletionMessage(User $user): string
    {
        return "🎓 *SURVEY BERHASIL DISELESAIKAN!* 🎓\n\n" .
            "Halo *{$user->full_name}*,\n\n" .
            "Terima kasih telah menyelesaikan formulir survey.\n\n" .
            "📚 *INFORMASI UJIAN*\n" . $this->getExamInformation($user) . "\n" .
            "📋 *LANGKAH SELANJUTNYA*\n" . $this->getNextStepsAfterSurvey() . "\n" .
            "Selamat! Proses pendaftaran Anda semakin dekat. 🙏";
    }

    private function getBillingInformation(User $user): string
    {
        try {
            $user->load(['jenjang', 'kategori']);

            $info = "• Jenjang: *{$user->jenjang->name}*\n• Kategori: *{$user->kategori->name}*\n\n";

            $items = BayaJenis::with(['bayaItem'])
                ->where('category', $user->kategori->name)
                ->get()
                ->groupBy('group');

            if ($items->isNotEmpty()) {
                $info .= "*Rincian Biaya:*\n";
                foreach ($items as $group => $groupItems) {
                    $info .= "\n*{$group}:*\n";
                    foreach ($groupItems as $item) {
                        $amount = number_format($item->amount, 0, ',', '.');
                        $info .= "• {$item->bayaItem->name}: Rp {$amount}\n";
                    }
                }
            } else {
                $info .= "*Biaya akan diinformasikan lebih lanjut oleh admin.*\n";
            }

            return $info;
        } catch (\Exception $e) {
            Log::warning('[WhatsAppBroadcastService] getBillingInformation failed: ' . $e->getMessage());
            return "*Biaya akan diinformasikan lebih lanjut oleh admin.*\n";
        }
    }

    private function getPaymentInstructions(): string
    {
        return "*Metode Pembayaran:*\n" .
            "1. *Transfer Bank*\n   • Bank: BCA\n   • Rekening: 1234567890\n\n" .
            "2. *Pembayaran Online*\n   • Gunakan fitur pembayaran di website\n\n" .
            "*Catatan:* Simpan dan upload bukti pembayaran di website.\n";
    }

    private function getExamInformation(User $user): string
    {
        try {
            $user->load(['jenjang', 'kategori']);

            return "• Jenjang: *{$user->jenjang->name}*\n" .
                "• Kategori: *{$user->kategori->name}*\n\n" .
                "*Jadwal Ujian:*\n• Tanggal: Akan diinformasikan lebih lanjut\n" .
                "• Waktu: 08:00 - 12:00 WIB\n• Durasi: 3 jam\n\n" .
                "*Materi:* Akademik, Baca Al-Quran, Wawancara, Psikologi\n";
        } catch (\Exception $e) {
            return "*Informasi ujian akan diinformasikan lebih lanjut oleh admin.*\n";
        }
    }

    private function getNextStepsAfterSurvey(): string
    {
        return "1. Tunggu konfirmasi verifikasi data\n" .
            "2. Persiapkan materi ujian\n" .
            "3. Pastikan nomor WhatsApp aktif untuk notifikasi\n";
    }

    private function getPaymentConfirmationMessage(User $user, $tagihan, string $type): string
    {
        $amount   = 'Rp ' . number_format($tagihan->total_amount, 0, ',', '.');
        $orderId  = $tagihan->order_id;
        $itemName = $tagihan->item_name;
        $detail   = "• Order ID: *{$orderId}*\n• Item: *{$itemName}*\n• Jumlah: *{$amount}*\n";

        return match ($type) {
            'success' => "✅ *PEMBAYARAN BERHASIL DITERIMA* ✅\n\nHalo *{$user->full_name}*,\n\nPembayaran Anda telah berhasil.\n\n📋 *Detail:*\n{$detail}\nTerima kasih! 🙏",
            'failed'  => "❌ *PEMBAYARAN GAGAL* ❌\n\nHalo *{$user->full_name}*,\n\n📋 *Detail:*\n{$detail}\nSilakan coba lagi.",
            'expired' => "⏰ *PEMBAYARAN KEDALUWARSA* ⏰\n\nHalo *{$user->full_name}*,\n\n📋 *Detail:*\n{$detail}\nBuat pembayaran baru di website.",
            default   => "📢 *UPDATE PEMBAYARAN*\n\nHalo *{$user->full_name}*,\n\n📋 *Detail:*\n{$detail}",
        };
    }
}
