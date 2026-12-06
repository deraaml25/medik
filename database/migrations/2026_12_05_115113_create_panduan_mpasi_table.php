<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('panduan_mpasi', function (Blueprint $table) {
            $table->id();
            $table->string('kategori');
            $table->decimal('usia_min_bulan', 4, 1)->default(0);
            $table->decimal('usia_maks_bulan', 4, 1)->default(24);
            $table->string('judul');
            $table->text('isi');
            $table->string('referensi_id', 20);
            $table->boolean('perlu_verifikasi')->default(false);
            $table->boolean('status_validasi')->default(false);
            $table->foreignId('divalidasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('divalidasi_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('panduan_mpasi');
    }
};
