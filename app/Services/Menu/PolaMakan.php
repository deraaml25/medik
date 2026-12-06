<?php

namespace App\Services\Menu;

class PolaMakan
{
    public function getFaktorPorsi(float $usiaBulan): float
    {
        // TODO-AHLI-GIZI: rasio faktor porsi (1.0 / 1.5 / 2.2) perlu ditinjau terhadap R6 (200:300:550 kkal/hari)
        if ($usiaBulan < 9.0) {
            return 1.0;
        }
        if ($usiaBulan < 12.0) {
            return 1.5;
        }

        return 2.2;
    }

    public function getTekstur(float $usiaBulan): string
    {
        if ($usiaBulan < 9.0) {
            return 'Halus: saring atau blender hingga lembut';
        }
        if ($usiaBulan < 12.0) {
            return 'Lumat kasar: cincang halus, tidak perlu disaring';
        }

        return 'Cincang kecil: mendekati makanan keluarga, pastikan lunak';
    }

    public function getFrekuensi(float $usiaBulan): string
    {
        if ($usiaBulan < 9.0) {
            return '2–3 kali makan + 1–2 selingan';
        }

        return '3–4 kali makan + 1–2 selingan';
    }
}
