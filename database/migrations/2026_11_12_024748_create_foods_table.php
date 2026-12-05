<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel bahan pangan lokal dan profil gizinya per 100 gram (berdasarkan TKPI).
     */
    public function up(): void
    {
        Schema::create('foods', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50)->unique();
            $table->string('nama', 100);
            $table->string('kelompok_pangan', 100)->nullable();
            $table->boolean('hewani')->default(false);
            $table->string('alergen', 50)->nullable(); // telur, ikan, kedelai, susu, kacang, udang
            $table->decimal('energi', 7, 2)->default(0); // kkal
            $table->decimal('protein', 6, 2)->default(0); // gram
            $table->decimal('zat_besi', 6, 2)->default(0); // mg
            $table->decimal('seng', 6, 2)->default(0); // mg
            $table->string('sumber_data', 100)->default('TKPI');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('foods');
    }
};
