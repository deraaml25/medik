<?php

namespace Database\Seeders;

use App\Models\WhoLms;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WhoLmsSeeder extends Seeder
{
    /**
     * Impor tabel LMS WHO resmi dari file CSV hasil ekspor tabel resmi WHO.
     */
    public function run(): void
    {
        $files = [
            'database/seeders/data/wfa_boys.csv',
            'database/seeders/data/wfa_girls.csv',
            'database/seeders/data/lhfa_boys.csv',
            'database/seeders/data/lhfa_girls.csv',
            'database/seeders/data/wfl_boys.csv',
            'database/seeders/data/wfl_girls.csv',
        ];

        DB::disableQueryLog();
        WhoLms::truncate();

        foreach ($files as $filePath) {
            $fullPath = base_path($filePath);
            if (!file_exists($fullPath)) {
                $this->command->error("File tidak ditemukan: {$fullPath}");
                continue;
            }

            $handle = fopen($fullPath, 'r');
            if ($handle === false) {
                continue;
            }

            // Skip header
            fgetcsv($handle);

            $batch = [];
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) < 13) {
                    continue;
                }

                $batch[] = [
                    'indikator' => $row[0],
                    'jenis_kelamin' => $row[1],
                    'usia_atau_panjang' => (float) $row[2],
                    'L' => (float) $row[3],
                    'M' => (float) $row[4],
                    'S' => (float) $row[5],
                    'sd3neg' => (float) $row[6],
                    'sd2neg' => (float) $row[7],
                    'sd1neg' => (float) $row[8],
                    'sd0' => (float) $row[9],
                    'sd1' => (float) $row[10],
                    'sd2' => (float) $row[11],
                    'sd3' => (float) $row[12],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                if (count($batch) >= 500) {
                    WhoLms::insert($batch);
                    $batch = [];
                }
            }

            if (!empty($batch)) {
                WhoLms::insert($batch);
            }

            fclose($handle);
        }
    }
}

