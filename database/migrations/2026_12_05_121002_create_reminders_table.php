<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->enum('jenis', ['timbang', 'ukur_ulang', 'vitamin_a', 'imunisasi_manual']);
            $table->date('jatuh_tempo');
            $table->timestamp('selesai_pada')->nullable();
            $table->string('catatan')->nullable();
            $table->timestamps();

            $table->unique(['child_id', 'jenis', 'jatuh_tempo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminders');
    }
};
