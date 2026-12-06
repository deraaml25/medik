<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('food_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->date('tanggal');
            $table->enum('waktu_makan', ['pagi', 'siang', 'malam', 'selingan']);
            $table->foreignId('recipe_id')->nullable()->constrained('recipe_templates')->nullOnDelete();
            $table->string('deskripsi_bebas')->nullable();
            $table->json('kelompok_manual')->nullable();
            $table->enum('porsi_habis', ['habis', 'setengah', 'sedikit', 'menolak']);
            $table->enum('reaksi', ['tidak_ada', 'ruam', 'muntah', 'diare', 'bengkak', 'sesak'])->nullable();
            $table->string('catatan', 300)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('food_logs');
    }
};
