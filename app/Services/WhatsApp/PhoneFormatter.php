<?php

namespace App\Services\WhatsApp;

use App\Services\WhatsApp\Contracts\PhoneFormatterContract;

/**
 * Implementasi normalisasi nomor telepon Indonesia untuk WhatsApp API.
 * Satu-satunya class yang tahu tentang format nomor. Tidak tahu HTTP atau message.
 */
class PhoneFormatter implements PhoneFormatterContract
{
    private const WHATSAPP_SUFFIX = '@s.whatsapp.net';

    /**
     * {@inheritdoc}
     * Output: "628xxxxx@s.whatsapp.net" — untuk /send/message
     */
    public function forSend(string $phone): string
    {
        return $this->normalize($phone) . self::WHATSAPP_SUFFIX;
    }

    /**
     * {@inheritdoc}
     * Output: "628xxxxx" — untuk /user/check
     */
    public function forCheck(string $phone): string
    {
        return $this->normalize($phone);
    }

    /**
     * {@inheritdoc}
     * Normalisasi ke format internasional Indonesia tanpa suffix.
     * Handles: 08xxx → 628xxx, 8xxx → 628xxx, 628xxx → 628xxx, +628xxx → 628xxx
     */
    public function normalize(string $phone): string
    {
        // Hapus semua karakter non-numerik (spasi, dash, plus, dll)
        $phone = preg_replace('/[^0-9]/', '', $phone);

        if (!str_starts_with($phone, '62')) {
            if (str_starts_with($phone, '0')) {
                $phone = '62' . substr($phone, 1);
            } else {
                $phone = '62' . $phone;
            }
        }

        return $phone;
    }
}
