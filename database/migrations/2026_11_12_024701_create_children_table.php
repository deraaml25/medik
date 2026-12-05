<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi - tabel profil anak.
     */
    public function up(): void
    {
        Schema::create('children', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nama_panggilan', 100);
            $table->date('tanggal_lahir');
            $table->enum('jenis_kelamin', ['L', 'P']);
            // Daftar alergi disimpan sebagai JSON array, mis. ["telur","ikan"]
            $table->json('alergi')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Balik migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('children');
    }
};
