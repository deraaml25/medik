<?php

namespace App\Services\Menu;

class UrtFormatter
{
    public function format(string $kode, float $gram): string
    {
        $kalibrasi = [
            'BRS' => ['label' => 'sdm', 'g' => 15],
            'BRM' => ['label' => 'sdm', 'g' => 15],
            'KTG' => ['label' => 'buah kecil', 'g' => 90],
            'UBI' => ['label' => 'potong sedang', 'g' => 70],
            'SKG' => ['label' => 'potong sedang', 'g' => 60],
            'JGG' => ['label' => 'sdm', 'g' => 15],
            'TPJ' => ['label' => 'sdm', 'g' => 10],
            'SUN' => ['label' => 'genggam kecil', 'g' => 25],
            'AYM' => ['label' => 'sdm cincang', 'g' => 15],
            'HTI' => ['label' => 'potong kecil', 'g' => 30],
            'HTS' => ['label' => 'potong kecil', 'g' => 30],
            'IKL' => ['label' => 'sdm daging ikan', 'g' => 15],
            'IKK' => ['label' => 'sdm daging ikan', 'g' => 15],
            'IKM' => ['label' => 'sdm daging ikan', 'g' => 15],
            'IKT' => ['label' => 'sdm daging ikan', 'g' => 15],
            'SAP' => ['label' => 'sdm cincang', 'g' => 15],
            'UDG' => ['label' => 'ekor sedang', 'g' => 12],
            'TLR' => ['label' => 'butir', 'g' => 55],
            'PYH' => ['label' => 'butir', 'g' => 10],
            'THU' => ['label' => 'potong kecil', 'g' => 30],
            'TMP' => ['label' => 'potong kecil', 'g' => 25],
            'KCM' => ['label' => 'sdm', 'g' => 15],
            'BYM' => ['label' => 'genggam kecil', 'g' => 25],
            'KNG' => ['label' => 'genggam kecil', 'g' => 25],
            'SWI' => ['label' => 'genggam kecil', 'g' => 25],
            'WRT' => ['label' => 'sdm parut', 'g' => 15],
            'LBU' => ['label' => 'potong dadu', 'g' => 30],
            'BRK' => ['label' => 'kuntum kecil', 'g' => 20],
            'TMT' => ['label' => 'buah kecil', 'g' => 40],
            'PSG' => ['label' => 'buah kecil', 'g' => 50],
            'APK' => ['label' => 'sdm lumat', 'g' => 15],
            'JRK' => ['label' => 'buah kecil', 'g' => 60],
            'PPY' => ['label' => 'potong dadu', 'g' => 30],
            'MYK' => ['label' => 'sdt', 'g' => 5],
            'MTG' => ['label' => 'sdt', 'g' => 5],
            'SSU' => ['label' => 'sdm', 'g' => 15],
            'KJU' => ['label' => 'sdm parut', 'g' => 10],
        ];

        $cfg = $kalibrasi[$kode] ?? ['label' => 'sdm', 'g' => 15];
        $qty = $gram / $cfg['g'];

        if ($qty <= 0.35) {
            return '± ¼ '.$cfg['label'];
        }
        if ($qty <= 0.65) {
            return '± ½ '.$cfg['label'];
        }
        if ($qty <= 0.85) {
            return '± ¾ '.$cfg['label'];
        }

        $rounded = round($qty * 2) / 2;
        $str = match ($rounded) {
            1.0 => '1',
            1.5 => '1½',
            2.5 => '2½',
            3.5 => '3½',
            default => rtrim(rtrim(number_format($rounded, 1, ',', ''), '0'), ','),
        };

        return '± '.$str.' '.$cfg['label'];
    }
}
