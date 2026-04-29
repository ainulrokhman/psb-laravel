<?php

namespace Database\Seeders;

use App\Models\MessageTemplate;
use Illuminate\Database\Seeder;

class PaymentTemplateSeeder extends Seeder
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
                'name' => 'Payment Success - Default',
                'type' => MessageTemplate::TYPE_PAYMENT,
                'subject' => 'Pembayaran Berhasil Diterima',
                'content' => "✅ *PEMBAYARAN BERHASIL DITERIMA* ✅\n\nHalo *{user_name}*,\n\nPembayaran Anda telah berhasil diproses dan diterima oleh sistem.\n\n📋 *Detail Pembayaran:*\n• Order ID: *{order_id}*\n• Item: *{item_name}*\n• Jumlah: *{amount}*\n• Waktu: *{payment_time}*\n• Metode: *{payment_method}*\n\n🎉 *Selamat!* Pembayaran Anda telah dikonfirmasi.\nSilakan lanjutkan proses pendaftaran Anda di website.\n\n📱 *Langkah Selanjutnya:*\n1. Login ke website PSB Online\n2. Lengkapi data biodata santri dan wali\n3. Isi formulir keuangan sesuai kemampuan\n4. Tunggu informasi jadwal ujian\n\n❓ *Butuh Bantuan?*\nHubungi admin di nomor ini untuk bantuan lebih lanjut.\n\nTerima kasih telah melakukan pembayaran! 🙏\nTim PSB Online",
                'variables' => [
                    'user_name' => 'User Full Name',
                    'order_id' => 'Order ID',
                    'item_name' => 'Item Name',
                    'amount' => 'Payment Amount',
                    'payment_time' => 'Payment Time',
                    'payment_method' => 'Payment Method'
                ],
                'is_active' => true,
                'created_by' => $userId,
                'updated_by' => $userId
            ],
            [
                'name' => 'Payment Failed - Default',
                'type' => MessageTemplate::TYPE_PAYMENT,
                'subject' => 'Pembayaran Gagal',
                'content' => "❌ *PEMBAYARAN GAGAL* ❌\n\nHalo *{user_name}*,\n\nPembayaran Anda gagal diproses.\n\n📋 *Detail Pembayaran:*\n• Order ID: *{order_id}*\n• Item: *{item_name}*\n• Jumlah: *{amount}*\n• Waktu: *{payment_time}*\n\n🔧 *Solusi:*\n1. Periksa saldo/kartu kredit Anda\n2. Pastikan data pembayaran benar\n3. Coba lagi dengan metode pembayaran lain\n4. Hubungi bank jika diperlukan\n\n❓ *Butuh Bantuan?*\nHubungi admin di nomor ini untuk bantuan lebih lanjut.\n\nTim PSB Online",
                'variables' => [
                    'user_name' => 'User Full Name',
                    'order_id' => 'Order ID',
                    'item_name' => 'Item Name',
                    'amount' => 'Payment Amount',
                    'payment_time' => 'Payment Time'
                ],
                'is_active' => true,
                'created_by' => $userId,
                'updated_by' => $userId
            ],
            [
                'name' => 'Payment Expired - Default',
                'type' => MessageTemplate::TYPE_PAYMENT,
                'subject' => 'Pembayaran Kedaluwarsa',
                'content' => "⏰ *PEMBAYARAN KEDALUWARSA* ⏰\n\nHalo *{user_name}*,\n\nPembayaran Anda telah kedaluwarsa.\n\n📋 *Detail Pembayaran:*\n• Order ID: *{order_id}*\n• Item: *{item_name}*\n• Jumlah: *{amount}*\n• Waktu: *{payment_time}*\n\n🔄 *Langkah Selanjutnya:*\n1. Buat pembayaran baru di website\n2. Pilih metode pembayaran yang tersedia\n3. Selesaikan pembayaran dalam waktu yang ditentukan\n\n❓ *Butuh Bantuan?*\nHubungi admin di nomor ini untuk bantuan lebih lanjut.\n\nTim PSB Online",
                'variables' => [
                    'user_name' => 'User Full Name',
                    'order_id' => 'Order ID',
                    'item_name' => 'Item Name',
                    'amount' => 'Payment Amount',
                    'payment_time' => 'Payment Time'
                ],
                'is_active' => true,
                'created_by' => $userId,
                'updated_by' => $userId
            ]
        ];

        foreach ($templates as $template) {
            MessageTemplate::updateOrCreate(
                [
                    'name' => $template['name'],
                    'type' => $template['type']
                ],
                $template
            );
        }

        $this->command->info('Payment templates seeded successfully!');
    }
}
