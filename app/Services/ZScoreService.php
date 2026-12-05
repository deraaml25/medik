<?php

namespace App\Services;

use App\Exceptions\ZScoreTidakDapatDihitung;
use App\Models\WhoLms;
use InvalidArgumentException;

class ZScoreService
{
    /**
     * Toleransi pembulatan di tepi rentang tabel LMS WHO (satuan bulan atau cm).
     */
    public const TOLERANSI_TEPI_LMS = 0.5;

    /**
     * Hitung umur dalam bulan berdasarkan tanggal lahir dan tanggal ukur:
     * Usia (bulan) = (tanggal ukur - tanggal lahir) / 30.4375 hari.
     */
    public function hitungUsiaBulan(string $tanggalLahir, string $tanggalUkur): float
    {
        $lahir = strtotime($tanggalLahir);
        $ukur = strtotime($tanggalUkur);

        if ($lahir === false || $ukur === false) {
            throw new InvalidArgumentException('Format tanggal lahir atau tanggal ukur tidak valid.');
        }

        if ($ukur < $lahir) {
            throw new InvalidArgumentException('Tanggal ukur tidak boleh sebelum tanggal lahir.');
        }

        $diffDetik = $ukur - $lahir;
        $diffHari = $diffDetik / 86400;

        return round($diffHari / 30.4375, 4);
    }

    /**
     * Hitung Z-Score menggunakan formula LMS WHO:
     * Jika L != 0, Z = ((X/M)^L - 1) / (L * S)
     * Jika L == 0, Z = ln(X/M) / S
     *
     * Penerapan penyesuaian WHO jika |Z| > 3 untuk indikator berbasis berat badan:
     * Jika Z > 3: Z_adj = 3 + (X - SD3) / (SD3 - SD2)
     * Jika Z < -3: Z_adj = -3 + (X - SD3neg) / (SD2neg - SD3neg)
     *
     * @throws ZScoreTidakDapatDihitung jika parameter tidak valid atau hasil tidak terdefinisi
     */
    public function hitungZScore(
        float $nilaiUkur,
        float $L,
        float $M,
        float $S,
        bool $isWeightIndicator = false,
        ?float $sd2 = null,
        ?float $sd3 = null,
        ?float $sd2neg = null,
        ?float $sd3neg = null
    ): float {
        if (! is_finite($nilaiUkur) || ! is_finite($L) || ! is_finite($M) || ! is_finite($S)) {
            throw new ZScoreTidakDapatDihitung('Parameter LMS atau nilai pengukuran tidak valid (bukan bilangan hingga).');
        }

        if ($nilaiUkur <= 0 || $M <= 0 || $S <= 0) {
            throw new ZScoreTidakDapatDihitung('Nilai pengukuran, median (M), dan simpangan (S) harus bernilai lebih dari nol.');
        }

        if (abs($L) < 0.00001) {
            $z = log($nilaiUkur / $M) / $S;
        } else {
            $z = (pow($nilaiUkur / $M, $L) - 1.0) / ($L * $S);
        }

        if (! is_finite($z)) {
            throw new ZScoreTidakDapatDihitung('Hasil perhitungan Z-score tidak terdefinisi.');
        }

        // Terapkan penyesuaian batas ekstrim WHO jika |Z| > 3 untuk indikator berbasis berat badan
        if ($isWeightIndicator && $sd2 !== null && $sd3 !== null && $sd2neg !== null && $sd3neg !== null) {
            if ($z > 3.0) {
                $diff = $sd3 - $sd2;
                if ($diff > 0) {
                    $z = 3.0 + ($nilaiUkur - $sd3) / $diff;
                }
            } elseif ($z < -3.0) {
                $diff = $sd2neg - $sd3neg;
                if ($diff > 0) {
                    $z = -3.0 + ($nilaiUkur - $sd3neg) / $diff;
                }
            }
        }

        if (! is_finite($z)) {
            throw new ZScoreTidakDapatDihitung('Hasil penyesuaian Z-score WHO tidak terdefinisi.');
        }

        return round($z, 3);
    }

    /**
     * Cari baris parameter LMS dalam rentang tabel who_lms untuk indikator dan jenis kelamin tersebut.
     * Mengembalikan null apabila data LMS tidak tersedia atau nilai input berada di luar rentang min-max tabel
     * (dengan toleransi pembulatan maksimal 0.5 satuan di tepi rentang).
     */
    public function getLmsRow(string $indikator, string $jenisKelamin, float $usiaAtauPanjang): ?WhoLms
    {
        if (! is_finite($usiaAtauPanjang)) {
            return null;
        }

        $rentang = WhoLms::where('indikator', $indikator)
            ->where('jenis_kelamin', $jenisKelamin)
            ->selectRaw('MIN(usia_atau_panjang) as batas_bawah, MAX(usia_atau_panjang) as batas_atas')
            ->first();

        if (! $rentang || $rentang->batas_bawah === null || $rentang->batas_atas === null) {
            return null;
        }

        $batasBawah = (float) $rentang->batas_bawah - self::TOLERANSI_TEPI_LMS;
        $batasAtas = (float) $rentang->batas_atas + self::TOLERANSI_TEPI_LMS;

        if ($usiaAtauPanjang < $batasBawah || $usiaAtauPanjang > $batasAtas) {
            return null;
        }

        return WhoLms::where('indikator', $indikator)
            ->where('jenis_kelamin', $jenisKelamin)
            ->orderByRaw('ABS(usia_atau_panjang - ?) ASC', [$usiaAtauPanjang])
            ->first();
    }
}
