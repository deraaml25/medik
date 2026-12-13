<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Riwayat menu MP-ASI yang ditampilkan ke orang tua (satu baris per anak per hari).
     */
    public function up(): void
    {
        Schema::create('recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->date('tanggal');
            $table->json('menu');
            $table->unsignedInteger('total_biaya');
            $table->json('ringkasan_gizi');
            $table->string('versi_aturan', 20);
            $table->timestamps();

            $table->unique(['child_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recommendations');
    }
};
