<?php

namespace App\Services\Menu;

class KebijakanMenu
{
    /**
     * Tentukan kebijakan menu tunggal berdasarkan tipe status dan level.
     *
     * @param  array<int, string>  $tipe
     * @return array{minimal_hewani: int, fokus: string, hindari: array<int, string>}
     */
    public static function untuk(array $tipe, string $level): array
    {
        if ($level === 'merah') {
            return config('menu.merah');
        }

        if ($level === 'kuning') {
            if (in_array('kurang', $tipe, true) || in_array('tren', $tipe, true) || empty($tipe)) {
                return config('menu.kuning_kurang_tren');
            }

            if (in_array('lebih', $tipe, true)) {
                return config('menu.kuning_lebih');
            }
        }

        return config('menu.hijau');
    }
}
