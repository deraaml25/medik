<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recipe_templates', function (Blueprint $table) {
            $table->unsignedTinyInteger('usia_min_bulan')->default(6)->after('langkah');
            $table->string('tekstur', 20)->nullable()->after('usia_min_bulan'); // lumat | lembik | keluarga (R9)
        });
    }

    public function down(): void
    {
        Schema::table('recipe_templates', function (Blueprint $table) {
            $table->dropColumn(['usia_min_bulan', 'tekstur']);
        });
    }
};
