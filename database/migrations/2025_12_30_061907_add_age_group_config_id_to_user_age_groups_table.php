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
        Schema::table('user_age_groups', function (Blueprint $table) {
            // Tambahkan kolom age_group_config_id (nullable untuk backward compatibility)
            $table->foreignId('age_group_config_id')
                ->nullable()
                ->after('user_id')
                ->constrained('age_group_configs')
                ->onDelete('set null') // Set null jika config dihapus, bukan cascade
                ->comment('Foreign key ke age_group_configs untuk referential integrity');
            
            // Tambahkan index untuk performa
            $table->index('age_group_config_id', 'idx_user_age_groups_config_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_age_groups', function (Blueprint $table) {
            $table->dropForeign(['age_group_config_id']);
            $table->dropIndex('idx_user_age_groups_config_id');
            $table->dropColumn('age_group_config_id');
        });
    }
};
