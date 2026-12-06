<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('foods', function (Blueprint $table) {
            $table->string('kelompok_who')->nullable()->after('kelompok_pangan');
            $table->boolean('bukan_kelompok')->default(false)->after('kelompok_who');
        });
    }

    public function down(): void
    {
        Schema::table('foods', function (Blueprint $table) {
            $table->dropColumn(['kelompok_who', 'bukan_kelompok']);
        });
    }
};
