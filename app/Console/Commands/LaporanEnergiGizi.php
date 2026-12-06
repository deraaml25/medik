<?php

namespace App\Console\Commands;

use App\Models\Child;
use App\Services\RekomendasiMenuService;
use Illuminate\Console\Command;

class LaporanEnergiGizi extends Command
{
    protected $signature = 'gizi:laporan-energi';

    protected $description = 'Hasilkan laporan perkiraan energi, target R6, skor keragaman, dan bahan diabaikan untuk usia 6–23 bulan.';

    public function handle(RekomendasiMenuService $menuService): int
    {
        $rows = [];
        $child = new Child([
            'nama_panggilan' => 'Simulasi',
            'jenis_kelamin' => 'L',
            'alergi' => [],
            'masih_asi' => true,
        ]);

        for ($usia = 6; $usia <= 23; $usia++) {
            $hasil = $menuService->susunMenu($child, (float) $usia, 'hijau', 0, 50000);
            $gizi = $hasil['gizi'] ?? [];

            $rows[] = [
                'usia_bulan' => $usia,
                'energi_kkal' => $gizi['energi'] ?? 0,
                'target_r6' => $gizi['target_energi_mpasi'] ?? '-',
                'persen' => isset($gizi['persen_target_energi']) ? $gizi['persen_target_energi'].'%' : '-',
                'skor_keragaman' => ($gizi['skor_keragaman'] ?? 0).'/8',
                'hewani' => ($gizi['flag_pangan_hewani'] ?? false) ? 'Ya' : 'Tidak',
                'bahan_diabaikan' => implode('; ', $gizi['bahan_diabaikan'] ?? []),
            ];
        }

        $this->table(
            ['Usia (bln)', 'Energi (kkal)', 'Target R6', 'Persen', 'Keragaman', 'Hewani', 'Bahan Diabaikan'],
            $rows
        );

        $csvPath = storage_path('app/laporan-energi.csv');
        $fp = fopen($csvPath, 'w');
        if ($fp !== false) {
            fputcsv($fp, ['usia_bulan', 'energi_kkal', 'target_r6', 'persen', 'skor_keragaman', 'hewani', 'bahan_diabaikan']);
            foreach ($rows as $row) {
                fputcsv($fp, $row);
            }
            fclose($fp);
            $this->info("Laporan disimpan ke: {$csvPath}");
        }

        return self::SUCCESS;
    }
}
