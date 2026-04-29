<?php

namespace Database\Seeders;

use App\Models\MessageTemplate;
use Illuminate\Database\Seeder;

class MessageTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get first admin user or create a system user
        $adminUser = \App\Models\User::where('role_id', 1)->first();
        $userId = $adminUser ? $adminUser->id : null;

        $templates = [
            [
                'name' => 'Registration Success - Default',
                'type' => MessageTemplate::TYPE_REGISTRATION,
                'subject' => 'Selamat! Registrasi Berhasil',
                'content' => "🎉 *SELAMAT! REGISTRASI BERHASIL* 🎉\n\nHalo *{user_name}*,\n\nTerima kasih telah mendaftar di PSB Online. Berikut informasi penting untuk Anda:\n\n🔐 *INFORMASI LOGIN*\n• Nomor HP: *{user_phone}*\n• PIN: *{login_pin}* (default)\n• Website: {website_url}\n\n💰 *INFORMASI TAGIHAN*\n{billing_info}\n\n💳 *CARA PEMBAYARAN*\n{payment_info}\n\n📱 *LANGKAH SELANJUTNYA*\n1. Login ke website menggunakan nomor HP dan PIN\n2. Lengkapi data biodata santri dan wali\n3. Isi formulir keuangan sesuai kemampuan\n4. Lakukan pembayaran sesuai instruksi\n\n❓ *BUTUH BANTUAN?*\nHubungi admin di nomor ini untuk bantuan lebih lanjut.\n\nSelamat bergabung! 🙏",
                'variables' => [
                    'user_name' => 'User Full Name',
                    'user_phone' => 'User Phone Number',
                    'login_pin' => 'Default Login PIN',
                    'website_url' => 'Website URL',
                    'billing_info' => 'Billing Information',
                    'payment_info' => 'Payment Instructions'
                ],
                'is_active' => true,
                'created_by' => $userId,
                'updated_by' => $userId
            ],
            [
                'name' => 'Survey Completion - Default',
                'type' => MessageTemplate::TYPE_SURVEY,
                'subject' => 'Survey Berhasil Diselesaikan',
                'content' => "🎓 *SURVEY BERHASIL DISELESAIKAN!* 🎓\n\nHalo *{user_name}*,\n\nTerima kasih telah menyelesaikan formulir survey. Berikut informasi penting tentang ujian di sekolah:\n\n📚 *INFORMASI UJIAN SEKOLAH*\n{exam_info}\n\n📋 *LANGKAH SELANJUTNYA*\n{next_steps}\n\n📞 *INFORMASI KONTAK*\n{contact_info}\n\nSelamat! Proses pendaftaran Anda semakin dekat dengan tahap ujian. 🙏",
                'variables' => [
                    'user_name' => 'User Full Name',
                    'user_phone' => 'User Phone Number',
                    'exam_info' => 'Exam Information',
                    'next_steps' => 'Next Steps Information',
                    'contact_info' => 'Contact Information'
                ],
                'is_active' => true,
                'created_by' => $userId,
                'updated_by' => $userId
            ],
            [
                'name' => 'Payment Notification - Coming Soon',
                'type' => MessageTemplate::TYPE_PAYMENT,
                'subject' => 'Coming Soon: Payment Notification',
                'content' => "🚧 *COMING SOON* 🚧\n\nHalo *{user_name}*,\n\nFitur notifikasi pembayaran akan segera hadir!\n\nFitur ini akan memungkinkan Anda menerima notifikasi otomatis tentang status pembayaran dan informasi terkait.\n\nTerima kasih atas kesabaran Anda. 🙏",
                'variables' => [
                    'user_name' => 'User Full Name'
                ],
                'is_active' => false,
                'created_by' => $userId,
                'updated_by' => $userId
            ],
            [
                'name' => 'Exam Information - Coming Soon',
                'type' => MessageTemplate::TYPE_EXAM,
                'subject' => 'Coming Soon: Exam Information',
                'content' => "🚧 *COMING SOON* 🚧\n\nHalo *{user_name}*,\n\nFitur informasi ujian akan segera hadir!\n\nFitur ini akan memungkinkan Anda menerima informasi lengkap tentang jadwal ujian, lokasi, dan persyaratan yang diperlukan.\n\nTerima kasih atas kesabaran Anda. 🙏",
                'variables' => [
                    'user_name' => 'User Full Name'
                ],
                'is_active' => false,
                'created_by' => $userId,
                'updated_by' => $userId
            ]
        ];

        foreach ($templates as $template) {
            MessageTemplate::create($template);
        }
    }
}
