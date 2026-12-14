<?php

namespace App\Services;

use App\Models\PanduanMpasi;
use App\Models\Recommendation;
use App\Models\User;

class MenuHalamanService
{
    public function __construct(
        protected ZScoreService $zScoreService,
        protected NutrisiService $nutrisiService,
        protected RekomendasiMenuService $menuService,
        protected FoodLogService $foodLogService,
        protected AnakAktif $anakAktif
    ) {}

    /**
     * Siapkan data menu MP-ASI harian anak milik pengguna (dipakai bersama oleh Mode Daftar dan Buku Resep).
     *
     * @return array<string, mixed>
     */
    public function siapkanDataMenu(User $user, int $rotasi = 0, ?int $anggaranKustom = null): array
    {
        $child = $this->anakAktif->untuk($user, ['latestMeasurement.nutritionStatus', 'budget']);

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
        $rencanaMingguan = ($dataResep['bisa_mpasi'] ?? false) && $level !== 'merah'
            ? $this->menuService->susunRencanaMingguan($child, $usiaBulan, $level, $anggaranKustom, $rotasi)
            : ['tersedia' => false, 'hari' => [], 'peringatan' => []];

        // Simpan hanya menu yang benar-benar ditampilkan (view menyembunyikan menu bila anggaran kurang/terlampaui).
        if (($dataResep['bisa_mpasi'] ?? false) && ! empty($dataResep['menu'])
            && ! $dataResep['anggaran_terlalu_kecil'] && $dataResep['masuk_anggaran']) {
            Recommendation::simpanTampilan($child, today()->toDateString(), $dataResep, RekomendasiMenuService::VERSI_ATURAN);
        }

        $panduanSemua = PanduanMpasi::query()
            ->where('status_validasi', true)
            ->where('usia_min_bulan', '<=', $usiaBulan)
            ->where('usia_maks_bulan', '>=', $usiaBulan)
            ->orderBy('id')
            ->get();

        $panduanAman = $panduanSemua->isNotEmpty()
            ? $panduanSemua->slice(today()->dayOfYear % $panduanSemua->count(), 3)->values()
            : collect();
        if ($panduanAman->count() < 3 && $panduanSemua->count() > $panduanAman->count()) {
            $panduanAman = $panduanAman->merge($panduanSemua->take(3 - $panduanAman->count()));
        }

        $skorAktualHariIni = $this->foodLogService->skorKeragamanAktualHariIni($child, today()->toDateString());
        $ringkasanMingguan = $this->foodLogService->ringkasanMingguan($child);

        $r9Key = $usiaBulan < 9.0 ? '6_8_bulan' : ($usiaBulan < 12.0 ? '9_11_bulan' : '12_23_bulan');
        $referensiR9 = $usiaBulan >= 6.0 && $usiaBulan < 24.0
            ? config("gizi.frekuensi_porsi_tekstur.{$r9Key}")
            : null;

        return [
            'child' => $child,
            'dataResep' => $dataResep,
            'rencanaMingguan' => $rencanaMingguan,
            'panduanAman' => $panduanAman,
            'skorAktualHariIni' => $skorAktualHariIni,
            'ringkasanMingguan' => $ringkasanMingguan,
            'referensiR9' => $referensiR9,
            'usiaBulan' => $usiaBulan,
            'level' => $level,
            'rotasi' => $rotasi,
            'dataBasi' => $dataBasi,
            'hariSejakUkur' => $hariSejakUkur,
            'alasanMerah' => $alasanMerah,
        ];
    }
}
