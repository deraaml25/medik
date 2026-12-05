<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi - tabel anggaran harian MP-ASI per anak.
     */
    public function up(): void
    {
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->unique()->constrained('children')->cascadeOnDelete();
            // Anggaran harian dalam rupiah
            $table->integer('nominal_harian')->default(15000);
            // Wilayah untuk penyesuaian harga bahan, mis. "nasional", "jawa_tengah"
            $table->string('wilayah', 100)->default('nasional');
            $table->timestamps();
        });
    }

    /**
     * Balik migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('budgets');
    }
};
