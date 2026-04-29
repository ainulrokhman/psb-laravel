<?php

namespace App\Services;

use App\Models\Tagihan;
use App\Models\User;
use App\Services\WhatsAppBroadcastService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PaymentNotificationService
{
    /**
     * Send payment success notification
     */
    public function sendPaymentSuccessNotification(Tagihan $tagihan, $notification = null)
    {
        try {
            $user = $tagihan->user;
            if (!$user) {
                return false;
            }

            // Send email notification
            $this->sendEmailNotification($user, $tagihan, 'success');

            // Send WhatsApp notification if configured
            $this->sendWhatsAppNotification($user, $tagihan, 'success');

            return true;
        } catch (\Exception $e) {
            Log::error('PaymentNotificationService: Error sending success notification', [
                'tagihan_id' => $tagihan->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Send payment failed notification
     */
    public function sendPaymentFailedNotification(Tagihan $tagihan, $notification = null)
    {
        try {
            $user = $tagihan->user;
            if (!$user) {
                return false;
            }

            // Send email notification
            $this->sendEmailNotification($user, $tagihan, 'failed');

            // Send WhatsApp notification if configured
            $this->sendWhatsAppNotification($user, $tagihan, 'failed');

            return true;
        } catch (\Exception $e) {
            Log::error('PaymentNotificationService: Error sending failed notification', [
                'tagihan_id' => $tagihan->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Send payment expired notification
     */
    public function sendPaymentExpiredNotification(Tagihan $tagihan, $notification = null)
    {
        try {
            $user = $tagihan->user;
            if (!$user) {
                return false;
            }

            // Send email notification
            $this->sendEmailNotification($user, $tagihan, 'expired');

            // Send WhatsApp notification if configured
            $this->sendWhatsAppNotification($user, $tagihan, 'expired');

            return true;
        } catch (\Exception $e) {
            Log::error('PaymentNotificationService: Error sending expired notification', [
                'tagihan_id' => $tagihan->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Send email notification
     */
    private function sendEmailNotification(User $user, Tagihan $tagihan, $type)
    {
        try {
            if (empty($user->email)) {
                return false;
            }

            $subject = $this->getEmailSubject($type);
            $message = $this->getEmailMessage($user, $tagihan, $type);

            // TODO: Implement actual email sending
            // Mail::to($user->email)->send(new PaymentNotificationMail($subject, $message));

            return true;
        } catch (\Exception $e) {
            Log::error('PaymentNotificationService: Error sending email notification', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Send WhatsApp notification
     */
    private function sendWhatsAppNotification(User $user, Tagihan $tagihan, $type)
    {
        try {
            if (empty($user->phone)) {
                return false;
            }

            // Use WhatsAppBroadcastService to send payment confirmation
            $whatsappService = app(WhatsAppBroadcastService::class);
            $result = $whatsappService->sendPaymentConfirmation($user, $tagihan, $type);

            if ($result['success']) {
                return true;
            } else {
                Log::error('PaymentNotificationService: WhatsApp notification failed', [
                    'user_id' => $user->id,
                    'phone' => $user->phone,
                    'type' => $type,
                    'order_id' => $tagihan->order_id,
                    'error' => $result['message'] ?? 'Unknown error'
                ]);
                return false;
            }
        } catch (\Exception $e) {
            Log::error('PaymentNotificationService: Error sending WhatsApp notification', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Get email subject based on notification type
     */
    private function getEmailSubject($type)
    {
        switch ($type) {
            case 'success':
                return 'Pembayaran Berhasil - PSB Online';
            case 'failed':
                return 'Pembayaran Gagal - PSB Online';
            case 'expired':
                return 'Pembayaran Kedaluwarsa - PSB Online';
            default:
                return 'Notifikasi Pembayaran - PSB Online';
        }
    }

    /**
     * Get email message content
     */
    private function getEmailMessage(User $user, Tagihan $tagihan, $type)
    {
        $amount = 'Rp ' . number_format($tagihan->total_amount, 0, ',', '.');
        $orderId = $tagihan->order_id;
        $itemName = $tagihan->item_name;

        switch ($type) {
            case 'success':
                return "Halo {$user->full_name},\n\n" .
                    "Pembayaran Anda telah berhasil diproses.\n\n" .
                    "Detail Pembayaran:\n" .
                    "• Order ID: {$orderId}\n" .
                    "• Item: {$itemName}\n" .
                    "• Jumlah: {$amount}\n" .
                    "• Waktu: " . now()->format('d/m/Y H:i:s') . "\n\n" .
                    "Terima kasih telah melakukan pembayaran. Silakan lanjutkan proses pendaftaran Anda.\n\n" .
                    "Salam,\nTim PSB Online";

            case 'failed':
                return "Halo {$user->full_name},\n\n" .
                    "Pembayaran Anda gagal diproses.\n\n" .
                    "Detail Pembayaran:\n" .
                    "• Order ID: {$orderId}\n" .
                    "• Item: {$itemName}\n" .
                    "• Jumlah: {$amount}\n\n" .
                    "Silakan coba lagi atau hubungi customer service untuk bantuan.\n\n" .
                    "Salam,\nTim PSB Online";

            case 'expired':
                return "Halo {$user->full_name},\n\n" .
                    "Pembayaran Anda telah kedaluwarsa.\n\n" .
                    "Detail Pembayaran:\n" .
                    "• Order ID: {$orderId}\n" .
                    "• Item: {$itemName}\n" .
                    "• Jumlah: {$amount}\n\n" .
                    "Silakan buat pembayaran baru untuk melanjutkan proses pendaftaran.\n\n" .
                    "Salam,\nTim PSB Online";

            default:
                return "Halo {$user->full_name},\n\n" .
                    "Ada update terkait pembayaran Anda.\n\n" .
                    "Detail Pembayaran:\n" .
                    "• Order ID: {$orderId}\n" .
                    "• Item: {$itemName}\n" .
                    "• Jumlah: {$amount}\n\n" .
                    "Salam,\nTim PSB Online";
        }
    }

    /**
     * Get WhatsApp message content
     */
    private function getWhatsAppMessage(User $user, Tagihan $tagihan, $type)
    {
        $amount = 'Rp ' . number_format($tagihan->total_amount, 0, ',', '.');
        $orderId = $tagihan->order_id;
        $itemName = $tagihan->item_name;

        switch ($type) {
            case 'success':
                return "✅ *Pembayaran Berhasil*\n\n" .
                    "Halo {$user->full_name},\n\n" .
                    "Pembayaran Anda telah berhasil diproses.\n\n" .
                    "📋 *Detail Pembayaran:*\n" .
                    "• Order ID: {$orderId}\n" .
                    "• Item: {$itemName}\n" .
                    "• Jumlah: {$amount}\n" .
                    "• Waktu: " . now()->format('d/m/Y H:i:s') . "\n\n" .
                    "Terima kasih telah melakukan pembayaran. Silakan lanjutkan proses pendaftaran Anda.\n\n" .
                    "Salam,\nTim PSB Online";

            case 'failed':
                return "❌ *Pembayaran Gagal*\n\n" .
                    "Halo {$user->full_name},\n\n" .
                    "Pembayaran Anda gagal diproses.\n\n" .
                    "📋 *Detail Pembayaran:*\n" .
                    "• Order ID: {$orderId}\n" .
                    "• Item: {$itemName}\n" .
                    "• Jumlah: {$amount}\n\n" .
                    "Silakan coba lagi atau hubungi customer service untuk bantuan.\n\n" .
                    "Salam,\nTim PSB Online";

            case 'expired':
                return "⏰ *Pembayaran Kedaluwarsa*\n\n" .
                    "Halo {$user->full_name},\n\n" .
                    "Pembayaran Anda telah kedaluwarsa.\n\n" .
                    "📋 *Detail Pembayaran:*\n" .
                    "• Order ID: {$orderId}\n" .
                    "• Item: {$itemName}\n" .
                    "• Jumlah: {$amount}\n\n" .
                    "Silakan buat pembayaran baru untuk melanjutkan proses pendaftaran.\n\n" .
                    "Salam,\nTim PSB Online";

            default:
                return "📢 *Update Pembayaran*\n\n" .
                    "Halo {$user->full_name},\n\n" .
                    "Ada update terkait pembayaran Anda.\n\n" .
                    "📋 *Detail Pembayaran:*\n" .
                    "• Order ID: {$orderId}\n" .
                    "• Item: {$itemName}\n" .
                    "• Jumlah: {$amount}\n\n" .
                    "Salam,\nTim PSB Online";
        }
    }
}
