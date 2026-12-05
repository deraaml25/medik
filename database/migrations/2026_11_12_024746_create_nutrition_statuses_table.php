<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi - tabel status gizi hasil hitung z-score WHO.
     */
    public function up(): void
    {
        Schema::create('nutrition_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('measurement_id')->unique()->constrained('measurements')->cascadeOnDelete();
            // Z-score BB/U (Berat Badan per Umur)
            $table->decimal('z_bbu', 6, 3)->nullable();
            // Z-score TB/U (Tinggi/Panjang Badan per Umur)
            $table->decimal('z_tbu', 6, 3)->nullable();
            // Z-score BB/TB (Berat Badan per Tinggi/Panjang Badan)
            $table->decimal('z_bbtb', 6, 3)->nullable();
            // Kategori naratif gabungan, mis. "Gizi baik, Normal, Normal"
            $table->string('kategori', 200)->nullable();
            // Level peringatan: hijau, kuning, merah
            $table->enum('level', ['hijau', 'kuning', 'merah'])->default('hijau');
            $table->timestamps();
        });
    }

    /**
     * Balik migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('nutrition_statuses');
    }
};
