<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel template resep MP-ASI.
     */
    public function up(): void
    {
        Schema::create('recipe_templates', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->text('langkah');
            $table->boolean('status_validasi')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recipe_templates');
    }
};
