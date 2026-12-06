<?php

namespace App\Support;

class Gizi
{
    /**
     * Ambil perkiraan target energi MPASI (di luar ASI) dalam kkal/hari (R6).
     * Mengembalikan null untuk usia di luar rentang 6–23 bulan.
     */
    public static function targetEnergiMpasi(float $usiaBulan): ?int
    {
        // R6: 6-8 bulan = 200, 9-11 bulan = 300, 12-23 bulan = 550
        if ($usiaBulan < 6.0 || $usiaBulan >= 24.0) {
            return null;
        }

        if ($usiaBulan < 9.0) {
            return 200; // R6
        }

        if ($usiaBulan < 12.0) {
            return 300; // R6
        }

        return 550; // R6
    }

    /**
     * Ambil data AKG 2019 total per hari (R1).
     * Mengembalikan null untuk usia di luar rentang 6–23 bulan.
     *
     * @return array{energi_kkal: int, protein_g: int, zat_besi_mg: int, seng_mg: int, natrium_mg: int}|null
     */
    public static function akgUntuk(float $usiaBulan): ?array
    {
        // R1: 6-11 bulan dan 1-3 tahun (12-23 bulan dalam cakupan aplikasi)
        if ($usiaBulan < 6.0 || $usiaBulan >= 24.0) {
            return null;
        }

        $akg = config('gizi.akg', []);

        if ($usiaBulan < 12.0) {
            return $akg['6_11_bulan'] ?? null; // R1
        }

        return $akg['1_3_tahun'] ?? null; // R1
    }

    /**
     * Ambil label Bahasa Indonesia untuk kunci kelompok pangan WHO (R2).
     */
    public static function kelompokLabel(string $kunci): string
    {
        return (string) config("gizi.kelompok_who.{$kunci}", $kunci);
    }
}
