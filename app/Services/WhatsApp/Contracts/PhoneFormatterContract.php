<?php

namespace App\Services\WhatsApp\Contracts;

/**
 * Contract untuk normalisasi dan pemformatan nomor telepon.
 * Memisahkan concerns phone formatting dari HTTP dan messaging.
 *
 * @see \App\Services\WhatsApp\PhoneFormatter
 */
interface PhoneFormatterContract
{
    /**
     * Format nomor telepon untuk pengiriman pesan (/send/message).
     * Output: "628xxxxx@s.whatsapp.net"
     */
    public function forSend(string $phone): string;

    /**
     * Format nomor telepon untuk pengecekan nomor (/user/check).
     * Output: "628xxxxx" (plain, tanpa suffix)
     */
    public function forCheck(string $phone): string;

    /**
     * Normalisasi nomor ke format internasional Indonesia (tanpa suffix).
     * Output: "628xxxxx"
     */
    public function normalize(string $phone): string;
}
