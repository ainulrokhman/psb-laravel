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
        Schema::create('biodata_field_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenjang_id')->nullable()->constrained('jenjangs')->onDelete('cascade')->comment('NULL = default untuk semua jenjang');
            $table->foreignId('step_id')->constrained('biodata_steps')->onDelete('cascade');
            $table->string('field_name', 100)->comment('Nama field: nik, fullname, nisn, dll');
            $table->string('field_label', 255)->comment('Label yang ditampilkan');
            $table->enum('field_type', ['text', 'number', 'select', 'date', 'email', 'textarea'])->comment('Tipe field');
            $table->boolean('is_required')->default(false)->comment('Field wajib diisi');
            $table->boolean('is_visible')->default(true)->comment('Field ditampilkan');
            $table->text('validation_rules')->nullable()->comment('JSON: {"min": 16, "max": 16, "pattern": "numeric"}');
            $table->integer('field_order')->default(0)->comment('Urutan field');
            $table->text('options')->nullable()->comment('JSON untuk select/radio: [{"value": "Laki-laki", "label": "Laki-laki"}]');
            $table->text('placeholder')->nullable()->comment('Placeholder untuk input');
            $table->text('tooltip')->nullable()->comment('Tooltip untuk field');
            $table->timestamps();

            $table->index(['jenjang_id', 'field_name'], 'idx_jenjang_field');
            $table->index('step_id', 'idx_step');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('biodata_field_configs');
    }
};
