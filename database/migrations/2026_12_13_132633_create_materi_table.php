<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materi', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('slug')->unique();
            $table->text('ringkasan');
            $table->longText('isi');
            $table->string('kategori');
            $table->unsignedInteger('usia_min_bulan')->default(0);
            $table->unsignedInteger('usia_maks_bulan')->nullable();
            $table->string('sumber_nama');
            $table->string('sumber_url')->nullable();
            $table->string('referensi_id', 30)->nullable();
            $table->boolean('status_validasi')->default(false);
            $table->foreignId('divalidasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('divalidasi_pada')->nullable();
            $table->timestamp('dipublikasikan_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materi');
    }
};
