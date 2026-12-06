<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Services\RekomendasiMenuService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class KarakterisasiLogikaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_karakterisasi_matriks_rekomendasi_menu(): void
    {
        $service = new RekomendasiMenuService;
        $fixturePath = base_path('tests/fixtures/karakterisasi.json');

        $hasil = [];
        foreach ([6, 9, 12, 18] as $usia) {
            foreach (['hijau', 'kuning', 'merah'] as $level) {
                foreach ([['label' => 'none', 'val' => []], ['label' => 'telur', 'val' => ['telur']]] as $alergi) {
                    foreach ([10000, 25000] as $anggaran) {
                        $child = new Child([
                            'nama_panggilan' => 'Uji',
                            'jenis_kelamin' => 'L',
                            'alergi' => $alergi['val'],
                            'masih_asi' => true,
                        ]);

                        $res = $service->susunMenu($child, (float) $usia, $level, 0, $anggaran);
                        $key = "{$usia}_{$level}_{$alergi['label']}_{$anggaran}";

                        $hasil[$key] = [
                            'resep_ids' => array_column($res['menu'] ?? [], 'id'),
                            'total_biaya' => $res['total_biaya'] ?? 0,
                            'mode' => $res['mode'] ?? null,
                            'tekstur' => $res['tekstur'] ?? null,
                            'frekuensi' => $res['frekuensi'] ?? null,
                            'minimal_hewani' => $res['minimal_hewani'] ?? null,
                        ];
                    }
                }
            }
        }

        if (! file_exists($fixturePath)) {
            if (! is_dir(dirname($fixturePath))) {
                mkdir(dirname($fixturePath), 0755, true);
            }
            file_put_contents($fixturePath, json_encode($hasil, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }

        $expected = json_decode(file_get_contents($fixturePath), true);
        $this->assertEquals($expected, $hasil);
    }
}
