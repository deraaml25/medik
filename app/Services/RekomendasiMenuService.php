<?php

namespace App\Services;

use App\Models\Child;
use App\Models\RecipeTemplate;

class RekomendasiMenuService
{
    /**
     * Faktor porsi berdasarkan usia anak:
     * - 6-8 bulan: x1.0
     * - 9-11 bulan: x1.5
     * - 12-23 bulan: x2.2
     */
    public function getFaktorPorsi(float $usiaBulan): float
    {
        if ($usiaBulan < 9.0) {
            return 1.0;
        }
        if ($usiaBulan < 12.0) {
            return 1.5;
        }

        return 2.2;
    }

    /**
     * Keterangan tekstur makanan:
     * - 6-8 bulan: Halus (saring atau blender hingga lembut)
     * - 9-11 bulan: Lumat kasar (cincang halus, tidak perlu disaring)
     * - 12-23 bulan: Cincang kecil (mendekati makanan keluarga, pastikan lunak)
     */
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

    /**
     * Keterangan frekuensi makan:
     * - 6-8 bulan: 2-3 kali makan + 1-2 selingan
     * - 9-23 bulan: 3-4 kali makan + 1-2 selingan
     */
    public function getFrekuensi(float $usiaBulan): string
    {
        if ($usiaBulan < 9.0) {
            return '2–3 kali makan + 1–2 selingan';
        }

        return '3–4 kali makan + 1–2 selingan';
    }

    /**
     * Konversi gram bahan menjadi Ukuran Rumah Tangga (URT) yang mudah ditakar di dapur.
     */
    public function formatUrt(string $kode, float $gram): string
    {
        $map = [
            'beras' => [15.0, 'sdm'],
            'lele' => [50.0, 'potong sedang'],
            'hati' => [30.0, 'buah'],
            'ayam' => [15.0, 'sdm cincang'],
            'telur' => [55.0, 'butir'],
            'tahu' => [50.0, 'potong kecil'],
            'tempe' => [25.0, 'potong kecil'],
            'wortel' => [15.0, 'sdm parut'],
            'bayam' => [25.0, 'genggam kecil'],
            'labu' => [25.0, 'potong dadu'],
            'kentang' => [80.0, 'buah kecil'],
            'ubi' => [80.0, 'potong sedang'],
            'pisang' => [60.0, 'buah kecil'],
            'alpukat' => [25.0, 'sdm kerok'],
            'minyak' => [5.0, 'sdt'],
            'singkong' => [60.0, 'potong sedang'],
            'kembung' => [15.0, 'sdm daging ikan'],
            'mujair' => [15.0, 'sdm suwiran'],
            'telur_puyuh' => [10.0, 'butir'],
            'jagung' => [15.0, 'sdm pipil'],
            'tepung_jagung' => [10.0, 'sdm'],
            'kangkung' => [25.0, 'genggam kecil'],
            'sawi' => [20.0, 'lembar'],
            'tomat' => [30.0, 'buah kecil'],
            'jeruk' => [50.0, 'buah kecil'],
            'pepaya' => [50.0, 'potong sedang'],
            'kacang_merah' => [10.0, 'sdm'],
            'soun' => [10.0, 'sdm'],
            'daging_sapi' => [15.0, 'sdm giling'],
            'hati_sapi' => [25.0, 'potong kecil'],
            'udang' => [12.0, 'ekor kupas'],
            'tenggiri' => [20.0, 'sdm daging ikan'],
            'brokoli' => [15.0, 'kuntum kecil'],
            'mentega' => [5.0, 'sdt'],
            'susu_uht' => [15.0, 'sdm'],
            'keju' => [10.0, 'sdm parut'],
            'beras_merah' => [15.0, 'sdm'],
        ];

        if (! isset($map[$kode])) {
            return '';
        }

        [$perUnit, $satuan] = $map[$kode];
        $rasio = $gram / $perUnit;

        if ($rasio <= 0.35) {
            $nilai = '¼';
        } elseif ($rasio <= 0.65) {
            $nilai = '½';
        } elseif ($rasio <= 0.85) {
            $nilai = '¾';
        } else {
            $rounded = round($rasio * 2) / 2;
            $nilai = fmod($rounded, 1.0) === 0.0
                ? (string) (int) $rounded
                : str_replace('.5', '½', (string) $rounded);
        }

        return "± {$nilai} {$satuan}";
    }

    /**
     * Susun daftar estimasi belanja satuan eceran warung berdasarkan total gram menu sehari.
     */
    public function susunBelanjaWarung(array $menuHarian): array
    {
        $satuanWarung = [
            'beras' => ['label' => 'Stok dapur (beras keluarga)', 'pack_gram' => 250, 'stok_dapur' => true],
            'minyak' => ['label' => 'Stok dapur (minyak/santan)', 'pack_gram' => 100, 'stok_dapur' => true],
            'lele' => ['label' => 'ekor lele segar', 'pack_gram' => 100, 'stok_dapur' => false],
            'hati' => ['label' => 'pasang hati ayam', 'pack_gram' => 100, 'stok_dapur' => false],
            'ayam' => ['label' => 'potong daging ayam', 'pack_gram' => 100, 'stok_dapur' => false],
            'telur' => ['label' => 'butir telur ayam', 'pack_gram' => 55, 'stok_dapur' => false],
            'tahu' => ['label' => 'buah tahu putih/kuning', 'pack_gram' => 50, 'stok_dapur' => false],
            'tempe' => ['label' => 'papan kecil tempe', 'pack_gram' => 100, 'stok_dapur' => false],
            'wortel' => ['label' => 'buah wortel', 'pack_gram' => 75, 'stok_dapur' => false],
            'bayam' => ['label' => 'ikat kecil bayam', 'pack_gram' => 100, 'stok_dapur' => false],
            'labu' => ['label' => 'potong labu kuning', 'pack_gram' => 150, 'stok_dapur' => false],
            'kentang' => ['label' => 'buah kentang', 'pack_gram' => 100, 'stok_dapur' => false],
            'ubi' => ['label' => 'buah ubi jalar', 'pack_gram' => 150, 'stok_dapur' => false],
            'pisang' => ['label' => 'buah pisang matang', 'pack_gram' => 75, 'stok_dapur' => false],
            'alpukat' => ['label' => 'buah alpukat kecil', 'pack_gram' => 150, 'stok_dapur' => false],
            'singkong' => ['label' => 'potong singkong', 'pack_gram' => 150, 'stok_dapur' => false],
            'kembung' => ['label' => 'ekor ikan kembung', 'pack_gram' => 100, 'stok_dapur' => false],
            'mujair' => ['label' => 'ekor ikan mujair', 'pack_gram' => 120, 'stok_dapur' => false],
            'telur_puyuh' => ['label' => 'bungkus isi 10 butir telur puyuh', 'pack_gram' => 100, 'stok_dapur' => false],
            'jagung' => ['label' => 'bonggol jagung manis', 'pack_gram' => 150, 'stok_dapur' => false],
            'tepung_jagung' => ['label' => 'sachet kecil maizena', 'pack_gram' => 100, 'stok_dapur' => false],
            'kangkung' => ['label' => 'ikat kecil kangkung', 'pack_gram' => 100, 'stok_dapur' => false],
            'sawi' => ['label' => 'ikat kecil sawi hijau', 'pack_gram' => 100, 'stok_dapur' => false],
            'tomat' => ['label' => 'buah tomat', 'pack_gram' => 60, 'stok_dapur' => false],
            'jeruk' => ['label' => 'buah jeruk manis', 'pack_gram' => 80, 'stok_dapur' => false],
            'pepaya' => ['label' => 'potong pepaya matang', 'pack_gram' => 150, 'stok_dapur' => false],
            'kacang_merah' => ['label' => 'bungkus kecil kacang merah', 'pack_gram' => 100, 'stok_dapur' => false],
            'soun' => ['label' => 'bungkus kecil soun', 'pack_gram' => 50, 'stok_dapur' => false],
            'daging_sapi' => ['label' => 'kemasan/potong daging sapi', 'pack_gram' => 100, 'stok_dapur' => false],
            'hati_sapi' => ['label' => 'potong hati sapi', 'pack_gram' => 100, 'stok_dapur' => false],
            'udang' => ['label' => 'bungkus udang segar', 'pack_gram' => 100, 'stok_dapur' => false],
            'tenggiri' => ['label' => 'potong fillet ikan tenggiri', 'pack_gram' => 100, 'stok_dapur' => false],
            'brokoli' => ['label' => 'bonggol kecil brokoli', 'pack_gram' => 150, 'stok_dapur' => false],
            'mentega' => ['label' => 'Stok dapur (mentega/butter)', 'pack_gram' => 100, 'stok_dapur' => true],
            'susu_uht' => ['label' => 'kotak kecil susu UHT plain', 'pack_gram' => 200, 'stok_dapur' => false],
            'keju' => ['label' => 'batang kecil keju cheddar', 'pack_gram' => 60, 'stok_dapur' => false],
            'beras_merah' => ['label' => 'Stok dapur (beras merah)', 'pack_gram' => 250, 'stok_dapur' => true],
        ];

        $agregat = [];
        foreach ($menuHarian as $menu) {
            foreach ($menu['bahan'] as $b) {
                $kode = $b['kode'];
                if (! isset($agregat[$kode])) {
                    $agregat[$kode] = [
                        'kode' => $kode,
                        'nama' => $b['nama'],
                        'total_gram' => 0,
                        'harga_100g' => $b['harga_100g'],
                    ];
                }
                $agregat[$kode]['total_gram'] += $b['gram'];
            }
        }

        $daftarBelanja = [];
        $totalBelanjaWarung = 0;

        foreach ($agregat as $kode => $item) {
            $info = $satuanWarung[$kode] ?? ['label' => 'bungkus (±100 g)', 'pack_gram' => 100, 'stok_dapur' => false];
            $packGram = $info['pack_gram'];
            $jumlahBeli = (int) max(1, ceil($item['total_gram'] / $packGram));
            $gramBeli = $jumlahBeli * $packGram;

            if ($info['stok_dapur']) {
                $daftarBelanja[] = [
                    'nama' => $item['nama'],
                    'total_gram' => $item['total_gram'],
                    'saran_beli' => $info['label'],
                    'gram_beli' => $item['total_gram'],
                    'estimasi_harga' => 0,
                    'stok_dapur' => true,
                    'catatan_sisa' => 'Ambil secukupnya dari persediaan dapur',
                ];

                continue;
            }

            $estimasiHarga = (int) round(($gramBeli * $item['harga_100g']) / 100.0);
            $sisaGram = max(0, $gramBeli - $item['total_gram']);
            $totalBelanjaWarung += $estimasiHarga;

            $daftarBelanja[] = [
                'nama' => $item['nama'],
                'total_gram' => $item['total_gram'],
                'saran_beli' => "{$jumlahBeli} {$info['label']} (±{$gramBeli} g)",
                'gram_beli' => $gramBeli,
                'estimasi_harga' => $estimasiHarga,
                'stok_dapur' => false,
                'catatan_sisa' => $sisaGram > 0
                    ? "Sisa ±{$sisaGram} g bisa untuk besok atau menu keluarga"
                    : 'Pas untuk kebutuhan hari ini',
            ];
        }

        return [
            'items' => $daftarBelanja,
            'total_belanja_warung' => $totalBelanjaWarung,
        ];
    }

    /**
     * Rekomendasikan 3 menu sehari sesuai usia, status gizi, alergi, dan rotasi.
     *
     * // TODO-AHLI-GIZI: Evaluasi apakah menu pendukung sementara untuk anak level merah
     * // perlu dibatasi lebih jauh (mis. hanya menu tinggi energi/protein tertentu).
     */
    public function susunMenu(Child $child, float $usiaBulan, string $level, int $rotasi = 0, ?int $anggaran = null): array
    {
        $mode = ($level === 'merah') ? 'rujukan' : 'rumahan';

        // Aturan keselamatan: Usia < 6 bulan tidak diberi menu MP-ASI
        if ($usiaBulan < 6.0) {
            return [
                'bisa_mpasi' => false,
                'mode' => $mode,
                'pesan' => 'Anak berusia di bawah 6 bulan. MPASI belum diberikan. Lanjutkan pemberian ASI eksklusif.',
                'menu' => [],
                'total_biaya' => 0,
                'anggaran' => $anggaran ?? 15000,
                'masuk_anggaran' => true,
                'anggaran_terlalu_kecil' => false,
                'anggaran_minimum' => 0,
                'belanja_warung' => ['items' => [], 'total_belanja_warung' => 0],
            ];
        }

        $faktor = $this->getFaktorPorsi($usiaBulan);
        $alergi = $child->alergi ?? [];
        $minimalHewani = ($level === 'hijau') ? 1 : 2;

        // Ambil resep tervalidasi dengan relasi ingredients dan food
        $resepList = RecipeTemplate::with(['ingredients.food.latestPrice'])
            ->where('status_validasi', true)
            ->get();

        $resepTersaring = [];

        foreach ($resepList as $r) {
            $adaAlergen = false;
            $mengandungHewani = false;
            $totalBiayaResep = 0.0;
            $detailBahan = [];

            foreach ($r->ingredients as $ing) {
                $food = $ing->food;
                if (! $food) {
                    continue;
                }

                // Cek alergi anak
                if ($food->alergen && in_array(strtolower($food->alergen), array_map('strtolower', $alergi))) {
                    $adaAlergen = true;
                    break;
                }

                if ($food->hewani) {
                    $mengandungHewani = true;
                }

                $hargaPer100g = $food->latestPrice ? $food->latestPrice->harga_per_100g : 2000.0;
                $gramDibutuhkan = $ing->gram_dasar_6_8_bulan * $faktor;
                $biayaBahan = ($gramDibutuhkan * $hargaPer100g) / 100.0;
                $totalBiayaResep += $biayaBahan;

                $detailBahan[] = [
                    'kode' => $food->kode,
                    'nama' => $food->nama,
                    'gram' => round($gramDibutuhkan),
                    'urt' => $this->formatUrt($food->kode, $gramDibutuhkan),
                    'biaya' => round($biayaBahan),
                    'harga_100g' => $hargaPer100g,
                    'hewani' => $food->hewani,
                ];
            }

            if ($adaAlergen) {
                continue;
            }

            $resepTersaring[] = [
                'id' => $r->id,
                'nama' => $r->nama,
                'langkah' => $r->langkah,
                'hewani' => $mengandungHewani,
                'biaya' => round($totalBiayaResep),
                'bahan' => $detailBahan,
            ];
        }

        // Pisahkan hewani dan nabati, urutkan berdasarkan biaya termurah
        $hewaniList = array_values(array_filter($resepTersaring, fn ($r) => $r['hewani']));
        $nabatiList = array_values(array_filter($resepTersaring, fn ($r) => ! $r['hewani']));

        usort($hewaniList, fn ($a, $b) => $a['biaya'] <=> $b['biaya']);
        usort($nabatiList, fn ($a, $b) => $a['biaya'] <=> $b['biaya']);

        // Hitung menu minimum yang disarankan (kombinasi termurah yang memenuhi minimal hewani)
        $minHewani = array_slice($hewaniList, 0, $minimalHewani);
        $sisaMinKebutuhan = max(0, 3 - count($minHewani));
        $minSisa = array_slice(
            array_merge(array_slice($nabatiList, 0, $sisaMinKebutuhan), array_slice($hewaniList, $minimalHewani)),
            0,
            $sisaMinKebutuhan
        );
        $menuMinimum = array_slice(array_merge($minHewani, $minSisa), 0, 3);
        $anggaranMinimum = array_sum(array_column($menuMinimum, 'biaya'));

        $nominalAnggaran = $anggaran ?? ($child->budget ? $child->budget->nominal_harian : 25000);

        if ($nominalAnggaran < $anggaranMinimum) {
            $menuHarian = $menuMinimum;
        } else {
            // Susun kombinasi 3 menu yang memenuhi syarat minimal hewani dan masuk anggaran
            $kandidatResep = $resepTersaring;
            $n = count($kandidatResep);
            $kombinasiValid = [];

            if ($n >= 3) {
                for ($i = 0; $i < $n - 2; $i++) {
                    for ($j = $i + 1; $j < $n - 1; $j++) {
                        for ($k = $j + 1; $k < $n; $k++) {
                            $trio = [$kandidatResep[$i], $kandidatResep[$j], $kandidatResep[$k]];
                            $jmlHewani = ($trio[0]['hewani'] ? 1 : 0) + ($trio[1]['hewani'] ? 1 : 0) + ($trio[2]['hewani'] ? 1 : 0);
                            if ($jmlHewani < $minimalHewani) {
                                continue;
                            }
                            $totalTrio = $trio[0]['biaya'] + $trio[1]['biaya'] + $trio[2]['biaya'];
                            if ($totalTrio <= $nominalAnggaran) {
                                // Urutkan hewani di awal (Makan Pagi/Siang)
                                usort($trio, fn ($a, $b) => ($b['hewani'] <=> $a['hewani']) ?: ($b['biaya'] <=> $a['biaya']));
                                $kombinasiValid[] = [
                                    'menu' => $trio,
                                    'total' => $totalTrio,
                                    'ids' => [$trio[0]['id'], $trio[1]['id'], $trio[2]['id']],
                                ];
                            }
                        }
                    }
                }
            }

            if (empty($kombinasiValid)) {
                $menuHarian = $menuMinimum;
            } else {
                // Prioritaskan menu paling padat/bervariasi yang masih masuk dalam anggaran
                usort($kombinasiValid, fn ($a, $b) => $b['total'] <=> $a['total']);

                // Pilih variasi yang berbeda signifikan untuk tombol "Variasi Menu Lain"
                $variasiTerpilih = [$kombinasiValid[0]];
                foreach ($kombinasiValid as $komb) {
                    if (count($variasiTerpilih) >= 12) {
                        break;
                    }
                    $sudahMirip = false;
                    foreach ($variasiTerpilih as $ada) {
                        $sama = count(array_intersect($komb['ids'], $ada['ids']));
                        if ($sama >= 2) {
                            $sudahMirip = true;
                            break;
                        }
                    }
                    if (! $sudahMirip) {
                        $variasiTerpilih[] = $komb;
                    }
                }

                // Jika variasi berbeda sedikit, lengkapi dari daftar kombinasi terdekat
                if (count($variasiTerpilih) < 3 && count($kombinasiValid) > 1) {
                    foreach ($kombinasiValid as $komb) {
                        if (count($variasiTerpilih) >= min(6, count($kombinasiValid))) {
                            break;
                        }
                        if (! in_array($komb, $variasiTerpilih, true)) {
                            $variasiTerpilih[] = $komb;
                        }
                    }
                }

                $pilihan = $variasiTerpilih[$rotasi % count($variasiTerpilih)];
                $menuHarian = $pilihan['menu'];
            }
        }

        $totalBiaya = array_sum(array_column($menuHarian, 'biaya'));
        $belanjaWarung = $this->susunBelanjaWarung($menuHarian);

        return [
            'bisa_mpasi' => true,
            'mode' => $mode,
            'faktor_porsi' => $faktor,
            'tekstur' => $this->getTekstur($usiaBulan),
            'frekuensi' => $this->getFrekuensi($usiaBulan),
            'menu' => $menuHarian,
            'total_biaya' => $totalBiaya,
            'anggaran' => $nominalAnggaran,
            'masuk_anggaran' => ($totalBiaya <= $nominalAnggaran),
            'anggaran_terlalu_kecil' => ($nominalAnggaran < $anggaranMinimum),
            'anggaran_minimum' => $anggaranMinimum,
            'minimal_hewani' => $minimalHewani,
            'alergi' => $alergi,
            'belanja_warung' => $belanjaWarung,
        ];
    }
}
