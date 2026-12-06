<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('nutrition_statuses', 'tipe')) {
            Schema::table('nutrition_statuses', function (Blueprint $table) {
                $table->json('tipe')->nullable()->after('level');
            });
        }

        // Backfill baris lama dari z-score & bb_tidak_naik tersimpan
        DB::table('nutrition_statuses')->orderBy('id')->chunkById(100, function ($rows): void {
            foreach ($rows as $row) {
                $zBbu = (float) $row->z_bbu;
                $zTbu = (float) $row->z_tbu;
                $zBbtb = (float) $row->z_bbtb;
                $tipe = [];

                if (($zBbu >= -3 && $zBbu < -2) || ($zTbu >= -3 && $zTbu < -2) || ($zBbtb >= -3 && $zBbtb < -2)) {
                    $tipe[] = 'kurang';
                }
                if ($zBbtb > 2 && $zBbtb <= 3) {
                    $tipe[] = 'lebih';
                }

                DB::table('nutrition_statuses')->where('id', $row->id)->update([
                    'tipe' => json_encode(array_values(array_unique($tipe))),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('nutrition_statuses', function (Blueprint $table) {
            $table->dropColumn('tipe');
        });
    }
};
