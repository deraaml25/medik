<?php

namespace App\Services;

use App\Models\User;

class MenuHalamanService
{
    public function __construct(
        protected ZScoreService $zScoreService,
        protected NutrisiService $nutrisiService,
        protected RekomendasiMenuService $menuService
    ) {}

    /**
     * Siapkan data menu MP-ASI harian anak milik pengguna (dipakai bersama oleh Mode Daftar dan Buku Resep).
     *
     * @return array<string, mixed>
     */
    public function siapkanDataMenu(User $user, int $rotasi = 0, ?int $anggaranKustom = null): array
    {
        $child = $user->children()->with(['latestMeasurement.nutritionStatus', 'budget'])->first();

        if (! $child || ! $child->latestMeasurement) {
            return [
                'child' => $child,
                'dataResep' => null,
                'usiaBulan' => 0.0,
                'level' => 'hijau',
                'rotasi' => 0,
                'dataBasi' => false,
                'hariSejakUkur' => 0,
                'alasanMerah' => [],
            ];
        }

        $latest = $child->latestMeasurement;
        $usiaBulan = $this->zScoreService->hitungUsiaBulan(
            $child->tanggal_lahir->format('Y-m-d'),
            today()->format('Y-m-d')
        );
        $level = $latest->nutritionStatus ? $latest->nutritionStatus->level : 'hijau';

        $alasanMerah = [];
        if ($level === 'merah' && $latest->nutritionStatus) {
            $alasanMerah = $this->nutrisiService->alasanMerah(
                (float) $latest->nutritionStatus->z_bbu,
                (float) $latest->nutritionStatus->z_tbu,
                (float) $latest->nutritionStatus->z_bbtb
            );
        }

        $hariSejakUkur = max(0, (int) $latest->tanggal->copy()->startOfDay()->diffInDays(today(), false));
        $dataBasi = $hariSejakUkur > NutrisiService::BATAS_DATA_BASI_HARI;

        $dataResep = $this->menuService->susunMenu($child, $usiaBulan, $level, $rotasi, $anggaranKustom);

        return [
            'child' => $child,
            'dataResep' => $dataResep,
            'usiaBulan' => $usiaBulan,
            'level' => $level,
            'rotasi' => $rotasi,
            'dataBasi' => $dataBasi,
            'hariSejakUkur' => $hariSejakUkur,
            'alasanMerah' => $alasanMerah,
        ];
    }
}
