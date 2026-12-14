<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resep_favorit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->foreignId('recipe_id')->constrained('recipe_templates')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['child_id', 'recipe_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resep_favorit');
    }
};
