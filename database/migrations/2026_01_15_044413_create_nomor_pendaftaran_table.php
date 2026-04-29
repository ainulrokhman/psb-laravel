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
        Schema::create('nomor_pendaftaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('nomor', 20)->unique();
            $table->string('kode_jenjang', 2);
            $table->year('tahun_pendaftaran');
            $table->integer('urutan');
            $table->dateTime('tanggal_pembayaran');
            $table->unsignedBigInteger('tagihan_id')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('tagihan_id')->references('id')->on('tagihans')->onDelete('set null');
            $table->index(['kode_jenjang', 'tahun_pendaftaran', 'urutan']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('nomor_pendaftaran');
    }
};
