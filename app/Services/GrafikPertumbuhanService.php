<?php

namespace App\Services;

use App\Models\Child;
use App\Models\Measurement;
use App\Models\WhoLms;
use Illuminate\Support\Collection;

class GrafikPertumbuhanService
{
    public function __construct(
        protected ZScoreService $zScoreService
    ) {}

    /**
     * Siapkan titik kurva WHO LMS dan titik pengukuran anak untuk grafik pertumbuhan.
     *
     * @param  Collection<int, Measurement>  $measurements
     * @return array{lms_rows: Collection<int, WhoLms>, titik_anak: array<int, array{usia: float, nilai: float}>}
     */
    public function siapkanData(Child $child, Collection $measurements, string $indikator = 'bb'): array
    {
        $indikatorKode = $indikator === 'tb' ? 'lhfa' : 'wfa';
        $lmsRows = WhoLms::query()
            ->where('indikator', $indikatorKode)
            ->where('jenis_kelamin', $child->jenis_kelamin)
            ->where('usia_atau_panjang', '<=', 24)
            ->orderBy('usia_atau_panjang')
            ->get();

        $titikAnak = [];
        foreach ($measurements as $m) {
            $usia = $this->zScoreService->hitungUsiaBulan(
                $child->tanggal_lahir->format('Y-m-d'),
                $m->tanggal->format('Y-m-d')
            );
            $titikAnak[] = [
                'usia' => $usia,
                'nilai' => $indikator === 'tb' ? (float) $m->tb : (float) $m->bb,
            ];
        }

        return [
            'lms_rows' => $lmsRows,
            'titik_anak' => $titikAnak,
        ];
    }
}
