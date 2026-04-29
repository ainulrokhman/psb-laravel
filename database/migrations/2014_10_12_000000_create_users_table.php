<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->integer('role_id')->default(2)->index('role_id');
            $table->string('full_name');
            $table->string('phone')->unique();
            $table->string('email');
            $table->string('nik');
            $table->enum('jenis_kelamin', ['Laki-laki', 'Perempuan']);
            $table->string('tempat_tinggal');
            $table->date('tanggal_lahir');
            $table->string('tempat_lahir');
            $table->enum('kewarganegaraan', ['WNI', 'WNA']);
            $table->string('provinsi');
            $table->string('kab_kota');
            $table->string('kecamatan');
            $table->string('kelurahan');
            $table->string('nisn');
            $table->string('npsn');
            $table->string('asal_sekolah');
            $table->integer('jenjang_id')->default(1);
            $table->integer('kategori_id')->default(1);
            $table->integer('anak_ke')->default(1);
            $table->integer('saudara_kandung')->default(0);
            $table->integer('saudara_tiri')->default(0);
            $table->integer('berat_badan');
            $table->integer('tinggi_badan');
            $table->string('golongan_darah');
            $table->string('riwayat_penyakit');
            $table->string('photo')->default(null);
            $table->string('pin');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
