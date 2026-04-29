<?php

namespace App\Services;

class SpintaxService
{
    /**
     * Generate a random variation from spintax text
     * 
     * @param string $text The spintax text with {option1|option2|option3} syntax
     * @return string The generated text with random choices
     */
    public function generate(string $text): string
    {
        return preg_replace_callback(
            '/\{([^{}]*)\}/',
            function ($matches) {
                $options = explode('|', $matches[1]);
                return trim($options[array_rand($options)]);
            },
            $text
        );
    }

    /**
     * Generate multiple variations from spintax text
     * 
     * @param string $text The spintax text
     * @param int $count Number of variations to generate
     * @return array Array of generated variations
     */
    public function generateMultiple(string $text, int $count = 5): array
    {
        $variations = [];
        for ($i = 0; $i < $count; $i++) {
            $variations[] = $this->generate($text);
        }
        return $variations;
    }

    /**
     * Get Indonesian greeting variations
     * 
     * @return array
     */
    public function getGreetingVariations(): array
    {
        return [
            "Assalamu'alaikum Wr. Wb.",
            "Assalamu'alaikum",
            "Selamat pagi",
            "Selamat siang",
            "Selamat sore",
            "Selamat malam",
            "Halo",
            "Hai"
        ];
    }

    /**
     * Get Indonesian closing variations
     * 
     * @return array
     */
    public function getClosingVariations(): array
    {
        return [
            "Terima kasih",
            "Terima kasih banyak",
            "Terima kasih atas perhatiannya",
            "Mohon maaf jika ada kesalahan",
            "Wassalamu'alaikum Wr. Wb.",
            "Wassalamu'alaikum",
            "Salam hormat",
            "Hormat kami"
        ];
    }

    /**
     * Get Indonesian notification variations
     * 
     * @return array
     */
    public function getNotificationVariations(): array
    {
        return [
            "Dengan ini kami informasikan",
            "Kami ingin menginformasikan",
            "Kami memberitahukan",
            "Kami mengabarkan",
            "Kami sampaikan",
            "Kami beritahukan",
            "Kami informasikan",
            "Kami kabarkan"
        ];
    }

    /**
     * Get Indonesian urgency variations
     * 
     * @return array
     */
    public function getUrgencyVariations(): array
    {
        return [
            "penting",
            "sangat penting",
            "mendesak",
            "urgent",
            "prioritas",
            "segera",
            "secepatnya",
            "segera mungkin"
        ];
    }

    /**
     * Get Indonesian action variations
     * 
     * @return array
     */
    public function getActionVariations(): array
    {
        return [
            "silakan",
            "mohon",
            "harap",
            "kami mohon",
            "kami harap",
            "kami minta",
            "tolong",
            "mohon bantuan"
        ];
    }

    /**
     * Create a spintax template for WhatsApp blast
     * 
     * @param string $userName
     * @param string $phone
     * @param string $pin
     * @return string
     */
    public function createBlastTemplate(string $userName, string $phone, string $pin): string
    {
        $template = "{Assalamu'alaikum Wr. Wb.|Assalamu'alaikum|Selamat pagi|Selamat siang|Selamat sore|Selamat malam}\n\n";
        $template .= "Bapak/Ibu Wali Murid *{$userName}*\n\n";
        $template .= "{Dengan ini kami informasikan|Kami ingin menginformasikan|Kami memberitahukan|Kami mengabarkan|Kami sampaikan|Kami beritahukan|Kami informasikan|Kami kabarkan} bahwa sistem Penerimaan Murid Baru (SPMB) SMP Istiqomah Sambas Purbalingga Boarding School sudah dapat diakses mulai hari Senin, 13 Oktober 2025 melalui website resmi sekolah yaitu :\n";
        $template .= "✨ *spmb.yisambas.sch.id* ✨\n\n";
        $template .= "🔑 *Akun & Password untuk login ke website pendaftaran:*\n\n";
        $template .= "📱 *Nomor HP :* {$phone}\n";
        $template .= "🔐 *PIN :* {$pin}\n\n";
        $template .= "✨ *Keistimewaan Jalur khusus Pesdik MI Istiqomah Sambas Purbalingga :*\n\n";
        $template .= "• {Prioritas|Keutamaan|Keistimewaan} dalam {seleksi|proses seleksi|pendaftaran}\n";
        $template .= "• {Diskon|Potongan harga|Harga khusus} {khusus|tertentu|spesial} untuk {pendaftar|calon siswa} dari MI Istiqomah Sambas\n";
        $template .= "• {Proses|Tahapan} {pendaftaran|seleksi} yang {lebih mudah|disederhanakan|lebih cepat}\n\n";
        $template .= "📱 *Langkah Selanjutnya:*\n";
        $template .= "1. {Login|Masuk} ke website PSB Online\n";
        $template .= "2. {Lengkapi|Isi} data biodata santri dan wali\n";
        $template .= "3. {Isi|Lengkapi} formulir keuangan sesuai kemampuan\n";
        $template .= "4. {Tunggu|Nantikan} informasi jadwal ujian\n\n";
        $template .= "❓ *Butuh Bantuan?*\n";
        $template .= "{Hubungi|Kontak} admin di nomor ini untuk bantuan lebih lanjut.\n\n";
        $template .= "{Terima kasih|Terima kasih banyak|Terima kasih atas perhatiannya|Mohon maaf jika ada kesalahan|Wassalamu'alaikum Wr. Wb.|Wassalamu'alaikum|Salam hormat|Hormat kami}!\n";
        $template .= "Tim PSB Online";

        return $template;
    }

    /**
     * Validate spintax syntax
     * 
     * @param string $text
     * @return bool
     */
    public function validateSpintax(string $text): bool
    {
        // Check for balanced braces
        $openBraces = substr_count($text, '{');
        $closeBraces = substr_count($text, '}');

        if ($openBraces !== $closeBraces) {
            return false;
        }

        // Check for valid spintax syntax
        if (!preg_match('/^[^{}]*(\{[^{}]*\}[^{}]*)*$/', $text)) {
            return false;
        }

        return true;
    }

    /**
     * Extract all spintax options from text
     * 
     * @param string $text
     * @return array
     */
    public function extractOptions(string $text): array
    {
        preg_match_all('/\{([^{}]*)\}/', $text, $matches);
        return $matches[1] ?? [];
    }

    /**
     * Count total possible variations
     * 
     * @param string $text
     * @return int
     */
    public function countVariations(string $text): int
    {
        $options = $this->extractOptions($text);
        $total = 1;

        foreach ($options as $option) {
            $count = count(explode('|', $option));
            $total *= $count;
        }

        return $total;
    }
}
