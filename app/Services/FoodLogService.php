<?php

namespace App\Services;

use App\Models\Child;
use App\Models\FoodLog;

class FoodLogService
{
    /**
     * Hitung skor keragaman AKTUAL hari ini dari food_logs (R2).
     * porsi_habis = 'menolak' tidak dihitung; 'sedikit' tetap dihitung (R2).
     *
     * @return array{skor: int, kelompok_ada: array<int, string>, kelompok_belum: array<int, string>}
     */
    public function skorKeragamanAktualHariIni(Child $anak, string $tanggal): array
    {
        $logs = FoodLog::with('recipe.ingredients.food')
            ->where('child_id', $anak->id)
            ->whereDate('tanggal', $tanggal)
            ->where('porsi_habis', '!=', 'menolak')
            ->get();

        $kelompok = [];
        foreach ($logs as $log) {
            if ($log->recipe) {
                foreach ($log->recipe->ingredients as $ing) {
                    $k = $ing->food?->kelompok_who;
                    if ($k !== null && $k !== '') {
                        $kelompok[] = $k;
                    }
                }
            }
            if (is_array($log->kelompok_manual)) {
                foreach ($log->kelompok_manual as $k) {
                    if (is_string($k) && $k !== '') {
                        $kelompok[] = $k;
                    }
                }
            }
        }

        if ($anak->masih_asi) {
            $kelompok[] = 'asi'; // R2
        }

        $kelompokAda = array_values(array_unique($kelompok));
        $semua = array_keys(config('gizi.kelompok_who', []));
        $kelompokBelum = array_values(array_diff($semua, $kelompokAda));

        return [
            'skor' => count($kelompokAda),
            'kelompok_ada' => $kelompokAda,
            'kelompok_belum' => $kelompokBelum,
        ];
    }

    /**
     * Ringkasan 7 hari terakhir dari food_logs.
     *
     * @return array{
     *     hari_dengan_hewani: int,
     *     rata_skor_keragaman: float,
     *     bahan_baru: array<int, string>,
     *     resep_sering_ditolak: array<int, string>
     * }
     */
    public function ringkasanMingguan(Child $anak): array
    {
        $mulai = now()->subDays(6)->toDateString();
        $logs = FoodLog::with('recipe.ingredients.food')
            ->where('child_id', $anak->id)
            ->whereDate('tanggal', '>=', $mulai)
            ->get();

        $perHari = $logs->groupBy(fn ($l) => $l->tanggal->toDateString());
        $hariHewani = 0;
        $totalSkor = 0;
        $bahanMingguIni = [];
        $tolakCount = [];

        foreach ($perHari as $tanggal => $items) {
            $adaHewani = false;
            foreach ($items as $log) {
                if ($log->porsi_habis === 'menolak') {
                    if ($log->recipe) {
                        $namaResep = $log->recipe->nama;
                        $tolakCount[$namaResep] = ($tolakCount[$namaResep] ?? 0) + 1;
                    }

                    continue;
                }
                if ($log->recipe) {
                    foreach ($log->recipe->ingredients as $ing) {
                        $food = $ing->food;
                        if (! $food) {
                            continue;
                        }
                        $bahanMingguIni[] = $food->nama;
                        if (in_array($food->kelompok_who, ['daging_ikan', 'telur'], true)) {
                            $adaHewani = true; // R3
                        }
                    }
                }
                if (is_array($log->kelompok_manual) && (in_array('daging_ikan', $log->kelompok_manual, true) || in_array('telur', $log->kelompok_manual, true))) {
                    $adaHewani = true; // R3
                }
            }
            if ($adaHewani) {
                $hariHewani++;
            }
            $totalSkor += $this->skorKeragamanAktualHariIni($anak, $tanggal)['skor'];
        }

        $jumlahHari = $perHari->count();

        return [
            'hari_dengan_hewani' => $hariHewani,
            'rata_skor_keragaman' => $jumlahHari > 0 ? round($totalSkor / $jumlahHari, 1) : 0.0,
            'bahan_baru' => array_values(array_unique($bahanMingguIni)),
            'resep_sering_ditolak' => array_keys(array_filter($tolakCount, fn ($c) => $c >= 2)),
        ];
    }

    /**
     * Pesan tenang untuk reaksi setelah makan; pesan gawat darurat untuk bengkak/sesak.
     * // TODO-AHLI-GIZI/dokter anak untuk menyetujui teks pesan reaksi.
     *
     * @return array{tingkat: string, pesan: string}|null
     */
    public function pesanReaksi(?string $reaksi): ?array
    {
        if ($reaksi === null || $reaksi === '' || $reaksi === 'tidak_ada') {
            return null;
        }

        if (in_array($reaksi, ['sesak', 'bengkak'], true)) {
            return [
                'tingkat' => 'darurat',
                'pesan' => 'Segera bawa anak ke layanan gawat darurat (IGD/Puskesmas terdekat) untuk pemeriksaan segera.',
            ];
        }

        return [
            'tingkat' => 'tenang',
            'pesan' => 'Hentikan sementara bahan yang dicurigai dan konsultasikan ke tenaga kesehatan. Catatan ini dapat ditunjukkan saat pemeriksaan.',
        ];
    }
}
