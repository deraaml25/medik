<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('foods', function (Blueprint $table) {
            $table->boolean('mengandung_telur')->default(false)->after('bukan_kelompok');
            $table->boolean('mengandung_madu')->default(false)->after('mengandung_telur');
            $table->boolean('mengandung_kacang_utuh')->default(false)->after('mengandung_madu');
        });
    }

    public function down(): void
    {
        Schema::table('foods', function (Blueprint $table) {
            $table->dropColumn(['mengandung_telur', 'mengandung_madu', 'mengandung_kacang_utuh']);
        });
    }
};
