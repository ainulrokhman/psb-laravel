<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;

use App\Models\FormOption;
use App\Models\FormQuestion;
use App\Models\Jenjang;
use App\Models\JenjangKategori;
use App\Models\Kategori;
use App\Models\Note;
use App\Models\QnA;
use App\Models\Role;
use App\Models\Tryout;
use Illuminate\Database\Seeder;
use App\Services\UserService;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        Role::factory(2)
            ->sequence(
                ['name' => 'Administrator'],
                ['name' => 'Santri'],
            )
            ->create();

        Tryout::factory(10)->create();
        QnA::factory(10)->create();

        JenjangKategori::factory(3)
            ->sequence(
                ['kategori' => 'SMP DQ 2'],
                ['kategori' => 'SMP DQ 4'],
                ['kategori' => 'SMA'],
            )
            ->create();

        Jenjang::factory(8)
            ->sequence(
                ['jenjang_kategori_id' => 1, 'jenjang' => 'SMPIT PUTRA'],
                ['jenjang_kategori_id' => 1, 'jenjang' => 'SMPIT PUTRI'],
                ['jenjang_kategori_id' => 2, 'jenjang' => 'SMPIT PUTRA'],
                ['jenjang_kategori_id' => 2, 'jenjang' => 'SMPIT PUTRI'],
                ['jenjang_kategori_id' => 2, 'jenjang' => 'SMPIT FULL DAY PUTRA'],
                ['jenjang_kategori_id' => 2, 'jenjang' => 'SMPIT FULL DAY PUTRI'],
                ['jenjang_kategori_id' => 3, 'jenjang' => 'SMAIT PUTRA'],
                ['jenjang_kategori_id' => 3, 'jenjang' => 'SMAIT PUTRI']
            )
            ->create();

        Kategori::factory(3)
            ->sequence(
                ['kategori' => 'Pindahan'],
                ['kategori' => 'Reguler'],
                ['kategori' => 'Siswa Darul Qur\'an Mulia']
            )
            ->create();

        // Create a sample non-admin user using the same flow as registration (also creates Wali)
        /** @var UserService $userService */
        $userService = app(UserService::class);
        $firstJenjangId = Jenjang::query()->value('id');
        $firstKategoriId = Kategori::query()->value('id');
        if ($firstJenjangId && $firstKategoriId) {
            $userService->register([
                'phone' => '082328686828',
                'name' => 'Guntur Pamuji',
                'jenjang' => $firstJenjangId,
                'kategori' => $firstKategoriId,
                'wali_name' => 'Orang Tua Guntur',
                'pin' => '123456',
            ]);
        }

        // Seed Administrator account directly (no wali via register flow)
        \App\Models\User::factory()->create([
            'full_name' => 'Ainul Rokhman',
            'phone'     => '085227099929',
            'pin'       => '123456',
            'role_id'   => 1
        ]);

        // Seed biaya data using dedicated seeder
        $this->call(BiayaSeeder::class);

        // Seed interview questions
        $this->call(InterviewQuestionSeeder::class);

        FormQuestion::factory(3)
            ->has(FormOption::factory(3))
            ->sequence(
                ['slug' => 'kesiapan', 'type' => 'select', 'question' => fake()->sentence(rand(3, 5))],
                ['slug' => 'kesiapan', 'type' => 'checkbox', 'question' => fake()->sentence(rand(3, 5))],
                ['slug' => 'kesiapan', 'type' => 'radio', 'question' => fake()->sentence(rand(3, 5))]
            )
            ->create();

        FormQuestion::factory(2)
            ->sequence(
                ['slug' => 'kesiapan', 'type' => 'text', 'question' => fake()->sentence(rand(3, 5))],
                ['slug' => 'kesiapan', 'type' => 'number', 'question' => fake()->sentence(rand(3, 5))]
            )
            ->create();

        FormQuestion::factory(3)
            ->has(FormOption::factory(3))
            ->sequence(
                ['slug' => 'survey', 'type' => 'select', 'question' => fake()->sentence(rand(3, 5))],
                ['slug' => 'survey', 'type' => 'checkbox', 'question' => fake()->sentence(rand(3, 5))],
                ['slug' => 'survey', 'type' => 'radio', 'question' => fake()->sentence(rand(3, 5))]
            )
            ->create();

        FormQuestion::factory(5)
            ->has(FormOption::factory(2))
            ->sequence(
                ['slug' => 'mcu', 'type' => 'radio', 'question' => fake()->sentence(rand(3, 5))]
            )
            ->create();

        FormQuestion::factory(2)
            ->sequence(
                ['slug' => 'survey', 'type' => 'text', 'question' => fake()->sentence(rand(3, 5))],
                ['slug' => 'survey', 'type' => 'number', 'question' => fake()->sentence(rand(3, 5))]
            )
            ->create();

        Note::factory(5)
            ->sequence(
                ['category' => 'keuangan', 'name' => 'Bahwa Orang Tua/Wali Santri Wajib Melunasi Seluruh Biaya Daftar Ulang Setelah Waktu Yang Telah Ditetapkan Ketika Pengumuman Kelulusan Dan Apabila Melewati Batas Yang Ditentukan Maka Orangtua/Wali Santri Dan Santri Yang Bersangkutan Siap Menerima Segala Keputusan Dan Atau Konsekuensi Yang Diberikan Oleh Pesantren Terpadu Darul Qur\'an Mulia.'],
                ['category' => 'keuangan', 'name' => 'Bahwa Orang Tua/Wali Santri Wajib Membayar SPP Paling Lambat Tanggal 10 (Sepuluh) Pada Setiap Bulannya Dan Apabila Melewati Batas Yang Ditentukan Maka Orang Tua/Wali Santri Dan Santri Yang Bersangkutan Siap Menerima Segala Keputusan Dan Atau Konsekuensi Yang Diberikan Oleh Pesantren Terpadu Darul Qur\'an Mulia.'],
                ['category' => 'keuangan', 'name' => 'Bahwa Orang Tua/Wali Santri Tidak Dapat Meminta Kembali Atas Dasar Apapun Seluruh Biaya Daftar Ulang, Uang Pangkal, SPP, MCU Dan Biaya Lainnya Yang Sudah Dibayarkan Apabila Mengundurkan Diri Setelah Dinyatakan Lulus Oleh Pesantren Terpadu Darul Qur\'an Mulia.'],
                ['category' => 'keuangan', 'name' => 'Bahwa Seluruh Peserta Seleksi PSB Melakukan Tes Kesehatan (MCU) Dan Jika Hasilnya Menyatakan Bahwa Peserta Memiliki Gangguan Kesehatan Baik Fisik, Psikis, Ataupun Penyakit Menular Maka Bersedia Untuk Menerima Segala Keputusan Dan Atau Konsekuensi Yang Diberikan Oleh Pesantren Terpadu Darul Qur’an Mulia.'],
                ['category' => 'keuangan', 'name' => 'Bahwa Orangtua/Wali Santri Dan Santri Yang Bersangkutan Mendukung Dan Menaati Segala Keputusan, Peraturan, Dan Tata Tertib Pesantren Terpadu Darul Qur\'an Mulia Dalam Hal Pelanggaran Perizinan, Penjengukan, Pola Interaksi Sesama Santri Dan Guru Serta Karyawan, Larangan Penggunaan Barang Elektronik Yang Tidak Dibawah Pengawasan Pesantren, Dan Larangan Terhadap Pelanggaran Ketertiban Proses Belajar-Mengajar, Pembinaan Dan Lainnya Yang Tertulis Di Dalam Tata Tertib. Apabila Kedapatan Melanggar Atas Ketentuan Dan Larangan Tersebut Maka Orang Tua/Wali Santri Dan Santri Yang Bersangkutan Siap Menerima Segala Keputusan Dan Atau Konsekuensi Yang Diberikan Oleh Pesantren Terpadu Darul Qur\'an Mulia.'],
            )
            ->create();

        // Seed settings
        $this->call(SettingsSeeder::class);
        $this->call(MessageTemplateSeeder::class);
        $this->call(PaymentTemplateSeeder::class);
        $this->call(MidtransSettingsSeeder::class);
    }
}
