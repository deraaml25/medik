<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel standar pertumbuhan anak WHO (metode LMS).
     * indikator: wfa (BB/U), lhfa (TB/U atau PB/U), wfl (BB/PB atau BB/TB)
     * jenis_kelamin: L, P
     * usia_atau_panjang: umur dalam bulan (0-24) atau panjang/tinggi badan (cm)
     */
    public function up(): void
    {
        Schema::create('who_lms', function (Blueprint $table) {
            $table->id();
            $table->string('indikator', 20); // wfa, lhfa, wfl
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->decimal('usia_atau_panjang', 5, 2);
            $table->decimal('L', 8, 4);
            $table->decimal('M', 8, 4);
            $table->decimal('S', 8, 5);
            $table->decimal('sd3neg', 7, 3)->nullable();
            $table->decimal('sd2neg', 7, 3)->nullable();
            $table->decimal('sd1neg', 7, 3)->nullable();
            $table->decimal('sd0', 7, 3)->nullable();
            $table->decimal('sd1', 7, 3)->nullable();
            $table->decimal('sd2', 7, 3)->nullable();
            $table->decimal('sd3', 7, 3)->nullable();
            $table->timestamps();

            $table->index(['indikator', 'jenis_kelamin', 'usia_atau_panjang']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('who_lms');
    }
};
