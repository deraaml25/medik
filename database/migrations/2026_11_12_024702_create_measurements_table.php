<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi - tabel pengukuran BB dan TB/PB anak.
     */
    public function up(): void
    {
        Schema::create('measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->date('tanggal');
            // Berat badan dalam kilogram (2–20 kg)
            $table->decimal('bb', 5, 2);
            // Tinggi/panjang badan dalam sentimeter (45–120 cm)
            $table->decimal('tb', 5, 2);
            // Cara mengukur: berbaring (panjang) atau berdiri (tinggi)
            $table->enum('cara_ukur', ['berbaring', 'berdiri'])->default('berbaring');
            $table->timestamps();
        });
    }

    /**
     * Balik migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('measurements');
    }
};
