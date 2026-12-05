<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan kolom perlu_verifikasi pada nutrition_statuses untuk menandai hasil Z-score ekstrem yang dikonfirmasi pengguna.
     */
    public function up(): void
    {
        Schema::table('nutrition_statuses', function (Blueprint $table) {
            $table->boolean('perlu_verifikasi')->default(false)->after('level');
        });
    }

    /**
     * Balik migrasi.
     */
    public function down(): void
    {
        Schema::table('nutrition_statuses', function (Blueprint $table) {
            $table->dropColumn('perlu_verifikasi');
        });
    }
};
