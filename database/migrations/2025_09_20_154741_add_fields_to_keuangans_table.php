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
        Schema::table('keuangans', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->after('id');
            $table->integer('spp_amount')->nullable()->comment('Nominal SPP yang dipilih');
            $table->integer('infaq_amount')->nullable()->comment('Nominal infaq yang diisi');
            $table->string('uang_pangkal_plan')->nullable()->comment('Pilihan paket uang pangkal');
            $table->boolean('is_agreed')->default(false)->comment('Status persetujuan surat pernyataan');
            $table->string('signature_image')->nullable()->comment('Path gambar tanda tangan');
            $table->enum('status', ['draft', 'submitted', 'approved', 'rejected'])->default('draft');
            $table->text('notes')->nullable()->comment('Catatan tambahan');

            // Foreign key constraint
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('keuangans', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn([
                'user_id',
                'spp_amount',
                'infaq_amount',
                'uang_pangkal_plan',
                'is_agreed',
                'signature_image',
                'status',
                'notes'
            ]);
        });
    }
};
