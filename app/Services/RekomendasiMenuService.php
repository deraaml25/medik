<?php

namespace App\Services;

use App\Models\Child;
use App\Models\FoodLog;
use App\Models\FoodPrice;
use App\Models\RecipeTemplate;
use App\Services\Menu\KebijakanMenu;
use Illuminate\Support\Facades\Cache;

class RekomendasiMenuService
{
    /**
     * Versi aturan penyusunan menu, disimpan di tabel recommendations.
     * Naikkan setiap kali aturan seleksi menu berubah.
     * 2.0: syarat energi 80-130% & MDD >= 5 (tugas 10), saring usia_min_bulan resep (tugas 12).
     */
    public const VERSI_ATURAN = '2.0';

    /** Harga cadangan (Rp/100 g) bila bahan belum punya harga sama sekali. */
    private const HARGA_CADANGAN_PER_100G = 2000.0;

    /**
     * Faktor porsi berdasarkan usia anak:
     * - 6-8 bulan: x1.0
     * - 9-11 bulan: x1.5
     * - 12-23 bulan: x2.2
     */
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
        $tipeStatus = $child->latestMeasurement?->nutritionStatus?->tipe ?? [];
        $minimalHewani = KebijakanMenu::untuk($tipeStatus, $level)['minimal_hewani'];

        // Ambil resep tervalidasi dengan relasi ingredients dan food
        $resepList = RecipeTemplate::with(['ingredients.food.latestPrice'])
            ->where('usia_min_bulan', '<=', $usiaBulan) // R9: hanya resep yang sesuai usia anak
            ->where('status_validasi', true)
            ->get();

        $resepTersaring = [];

        foreach ($resepList as $r) {
            $adaAlergen = false;
            $mengandungMadu = false;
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

                if ($food->mengandung_madu ?? false) {
                    $mengandungMadu = true;
                }

                if ($food->hewani) {
                    $mengandungHewani = true;
                }

                $hargaPer100g = $food->latestPrice?->harga_per_100g ?? self::HARGA_CADANGAN_PER_100G;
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
                    'mengandung_telur' => (bool) ($food->mengandung_telur ?? false),
                    'mengandung_kacang_utuh' => (bool) ($food->mengandung_kacang_utuh ?? false),
                ];
            }

            // R10: madu tidak untuk anak < 12 bulan
            if ($adaAlergen || ($usiaBulan < 12.0 && $mengandungMadu)) {
                continue;
            }

            $resepTersaring[] = [
                'id' => $r->id,
                'nama' => $r->nama,
                'langkah' => $r->langkah,
                'hewani' => $mengandungHewani,
                'biaya' => round($totalBiayaResep),
                'bahan' => $detailBahan,
                'gizi' => (new GiziMenuService)->hitungResep($r, $faktor),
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
                                $giziService = new GiziMenuService;
                                $kombinasiValid[] = [
                                    'menu' => $trio,
                                    'total' => $totalTrio,
                                    'ids' => [$trio[0]['id'], $trio[1]['id'], $trio[2]['id']],
                                    'gizi_hari' => $giziService->hitungHari($trio, $child, $usiaBulan),
                                ];
                            }
                        }
                    }
                }
            }

            if (empty($kombinasiValid)) {
                $menuHarian = $menuMinimum;
            } else {
                // Syarat gizi: pakai hanya kombinasi yang lolos; bila tidak ada, perilaku lama + peringatan di view.
                $kombinasiLolos = array_values(array_filter($kombinasiValid, fn ($k) => $this->memenuhiSyaratGizi($k['gizi_hari'])));
                if (! empty($kombinasiLolos)) {
                    $kombinasiValid = $kombinasiLolos;
                }

                // Prioritaskan kombinasi yang estimasi belanja warungnya juga masuk anggaran
                $kombinasiMasukBelanja = array_values(array_filter(
                    $kombinasiValid,
                    fn ($k) => ($this->susunBelanjaWarung($k['menu'])['total_belanja_warung'] ?? 0) <= $nominalAnggaran
                ));
                if (! empty($kombinasiMasukBelanja)) {
                    $kombinasiValid = $kombinasiMasukBelanja;
                }

                $kombinasiValid = $this->peringkatKombinasi($kombinasiValid, $this->resepSeringDitolakIds($child));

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
        $giziHarian = (new GiziMenuService)->hitungHari($menuHarian, $child, $usiaBulan);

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
            'gizi' => $giziHarian,
            'syarat_gizi_terpenuhi' => $this->memenuhiSyaratGizi($giziHarian),
        ];
    }

    /**
     * Ambil ID resep yang ditolak >= 3 kali dalam 14 hari terakhir (// HEURISTIK).
     *
     * @return array<int, int>
     */
    private function resepSeringDitolakIds(Child $child): array
    {
        if (! $child->exists) {
            return [];
        }

        return FoodLog::query()
            ->where('child_id', $child->id)
            ->where('porsi_habis', 'menolak')
            ->whereNotNull('recipe_id')
            ->whereDate('tanggal', '>=', now()->subDays(14)->toDateString())
            ->selectRaw('recipe_id, COUNT(*) as jml')
            ->groupBy('recipe_id')
            ->having('jml', '>=', 3)
            ->pluck('recipe_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Syarat gizi menu harian: energi dalam rentang target MP-ASI (R6, config gizi.heuristik)
     * dan skor keragaman >= MDD WHO (R2).
     *
     * @param  array<string, mixed>  $giziHari  hasil GiziMenuService::hitungHari
     */
    public function memenuhiSyaratGizi(array $giziHari): bool
    {
        $persen = $giziHari['persen_target_energi'] ?? null;

        return $persen !== null
            && $persen >= (float) config('gizi.heuristik.energi_persen_min', 80) // HEURISTIK
            && $persen <= (float) config('gizi.heuristik.energi_persen_max', 130) // HEURISTIK
            && (int) ($giziHari['skor_keragaman'] ?? 0) >= (int) config('gizi.mdd_min_kelompok', 5); // R2
    }

    /**
     * Peringkat kombinasi menu harian:
     * (a) memenuhi pangan hewani (R3, R4);
     * (b) tidak berisi resep yang sering ditolak (>= 3x dalam 14 hari) // HEURISTIK;
     * (c) skor keragaman WHO lebih tinggi (R2);
     * (d) persen energi terhadap target R6 dalam batas config('gizi.heuristik');
     * (e) biaya lebih rendah.
     *
     * @param  array<int, array<string, mixed>>  $kombinasi
     * @param  array<int, int>  $resepDitolakIds
     * @return array<int, array<string, mixed>>
     */
    public function peringkatKombinasi(array $kombinasi, array $resepDitolakIds = []): array
    {
        $minPersen = (float) config('gizi.heuristik.energi_persen_min', 80); // HEURISTIK
        $maxPersen = (float) config('gizi.heuristik.energi_persen_max', 130); // HEURISTIK

        usort($kombinasi, function (array $a, array $b) use ($minPersen, $maxPersen, $resepDitolakIds): int {
            $ga = $a['gizi_hari'] ?? [];
            $gb = $b['gizi_hari'] ?? [];

            $hewaniA = (bool) ($ga['flag_pangan_hewani'] ?? false);
            $hewaniB = (bool) ($gb['flag_pangan_hewani'] ?? false);
            if ($hewaniA !== $hewaniB) {
                return $hewaniB <=> $hewaniA;
            }

            if (! empty($resepDitolakIds)) {
                $tolakA = count(array_intersect($a['ids'] ?? [], $resepDitolakIds));
                $tolakB = count(array_intersect($b['ids'] ?? [], $resepDitolakIds));
                if ($tolakA !== $tolakB) {
                    return $tolakA <=> $tolakB; // HEURISTIK: bobot lebih rendah tanpa menyembunyikan
                }
            }

            $skorA = (int) ($ga['skor_keragaman'] ?? 0);
            $skorB = (int) ($gb['skor_keragaman'] ?? 0);
            if ($skorA !== $skorB) {
                return $skorB <=> $skorA;
            }

            $persenA = $ga['persen_target_energi'] ?? null;
            $persenB = $gb['persen_target_energi'] ?? null;
            $inRangeA = $persenA !== null && $persenA >= $minPersen && $persenA <= $maxPersen;
            $inRangeB = $persenB !== null && $persenB >= $minPersen && $persenB <= $maxPersen;
            if ($inRangeA !== $inRangeB) {
                return $inRangeB <=> $inRangeA;
            }

            return ($a['total'] ?? 0) <=> ($b['total'] ?? 0);
        });

        return $kombinasi;
    }

    /**
     * Susun rencana menu 7 hari (3 menu/hari) dengan algoritma greedy (maks 30 kandidat/hari),
     * pembatasan pengulangan resep, agregasi belanja mingguan, dan cache 24 jam.
     *
     * @return array<string, mixed>
     */
    public function susunRencanaMingguan(
        Child $anak,
        float $usiaBulan,
        string $level,
        ?int $anggaranHarian = null,
        int $rotasi = 0
    ): array {
        if ($usiaBulan < 6.0 || $level === 'merah') {
            return [
                'tersedia' => false,
                'alasan' => $level === 'merah' ? 'mode_rujukan' : 'usia_kurang_6_bulan',
                'hari' => [],
                'peringatan' => [],
            ];
        }

        $versiHarga = (string) (FoodPrice::max('updated_at') ?? '0');
        $versiResep = (string) (RecipeTemplate::max('updated_at') ?? '0');
        $versiData = md5($versiHarga.'|'.$versiResep.'|'.$rotasi);
        $usiaBulat = round($usiaBulan, 1);
        $cacheKey = "rencana_mingguan:{$anak->id}:{$usiaBulat}:{$level}:".($anggaranHarian ?? 'auto').":{$versiData}";

        return Cache::remember($cacheKey, now()->addHours(24), function () use ($anak, $usiaBulan, $level, $anggaranHarian, $rotasi): array {
            $nominalAnggaran = $anggaranHarian ?? (int) ($anak->budget->nominal_harian ?? 15000);
            $alergi = $anak->alergi ?? [];
            $faktor = $this->getFaktorPorsi($usiaBulan);
            $tipeStatus = $anak->latestMeasurement?->nutritionStatus?->tipe ?? [];
            $minimalHewani = KebijakanMenu::untuk($tipeStatus, $level)['minimal_hewani'];
            $giziService = new GiziMenuService;

            $semuaResep = RecipeTemplate::with(['ingredients.food.latestPrice'])
                ->where('usia_min_bulan', '<=', $usiaBulan) // R9: hanya resep yang sesuai usia anak
                ->where('status_validasi', true)
                ->get();

            $kandidatResep = [];
            foreach ($semuaResep as $r) {
                $adaAlergi = false;
                $mengandungMadu = false;
                $mengandungHewani = false;
                $totalBiayaResep = 0;
                $detailBahan = [];

                foreach ($r->ingredients as $ing) {
                    $food = $ing->food;
                    if (! $food) {
                        continue;
                    }
                    if (! empty($food->alergen) && in_array(strtolower($food->alergen), array_map('strtolower', $alergi), true)) {
                        $adaAlergi = true;
                        break;
                    }
                    if ($food->mengandung_madu ?? false) {
                        $mengandungMadu = true;
                    }

                    if ($food->hewani) {
                        $mengandungHewani = true;
                    }
                    $gramAktual = round($ing->gram_dasar_6_8_bulan * $faktor, 1);
                    $hargaPer100g = $food->latestPrice?->harga_per_100g ?? self::HARGA_CADANGAN_PER_100G;
                    $biayaBahan = ($gramAktual / 100) * $hargaPer100g;
                    $totalBiayaResep += $biayaBahan;

                    $detailBahan[] = [
                        'food_id' => $food->id,
                        'kode' => $food->kode,
                        'nama' => $food->nama,
                        'gram' => $gramAktual,
                        'harga_100g' => $hargaPer100g,
                        'biaya' => round($biayaBahan),
                        'kelompok_who' => $food->kelompok_who,
                        'mengandung_telur' => (bool) ($food->mengandung_telur ?? false),
                        'mengandung_kacang_utuh' => (bool) ($food->mengandung_kacang_utuh ?? false),
                    ];
                }

                // R10: madu tidak untuk anak < 12 bulan
                if ($adaAlergi || ($usiaBulan < 12.0 && $mengandungMadu)) {
                    continue;
                }

                $kandidatResep[] = [
                    'id' => $r->id,
                    'nama' => $r->nama,
                    'langkah' => $r->langkah,
                    'hewani' => $mengandungHewani,
                    'biaya' => round($totalBiayaResep),
                    'bahan' => $detailBahan,
                    'gizi' => $giziService->hitungResep($r, $faktor),
                ];
            }

            $hewaniPool = array_values(array_filter($kandidatResep, fn ($r) => $r['hewani']));
            $nabatiPool = array_values(array_filter($kandidatResep, fn ($r) => ! $r['hewani']));
            usort($hewaniPool, fn ($a, $b) => $a['biaya'] <=> $b['biaya']);
            usort($nabatiPool, fn ($a, $b) => $a['biaya'] <=> $b['biaya']);
            $hewaniTop = array_slice($hewaniPool, 0, 15);
            $nabatiTop = array_slice($nabatiPool, 0, 15);
            $pool = array_merge($hewaniTop, $nabatiTop);

            $peringatan = [];
            if (count($kandidatResep) < 3) {
                $peringatan[] = 'Jumlah resep yang sesuai usia dan alergi terlalu sedikit untuk variasi 7 hari penuh.';
            }

            $pakaiCount = [];
            $kemarinIds = [];
            $kombinasiKelompokTerpakai = [];
            $hariList = [];
            $semuaMenuMingguan = [];

            for ($h = 1; $h <= 7; $h++) {
                $kandidatHari = [];
                $poolCount = count($pool);

                for ($i = 0; $i < $poolCount && count($kandidatHari) < 30; $i++) {
                    for ($j = $i + 1; $j < $poolCount && count($kandidatHari) < 30; $j++) {
                        for ($k = $j + 1; $k < $poolCount && count($kandidatHari) < 30; $k++) {
                            $trio = [$pool[$i], $pool[$j], $pool[$k]];
                            $ids = [$trio[0]['id'], $trio[1]['id'], $trio[2]['id']];

                            // Cek batas pengulangan maks 2x per 7 hari & tidak berturut-turut
                            $melanggar = false;
                            foreach ($ids as $rid) {
                                if (($pakaiCount[$rid] ?? 0) >= 2 || in_array($rid, $kemarinIds, true)) {
                                    $melanggar = true;
                                    break;
                                }
                            }
                            if ($melanggar) {
                                continue;
                            }

                            $jmlHewani = ($trio[0]['hewani'] ? 1 : 0) + ($trio[1]['hewani'] ? 1 : 0) + ($trio[2]['hewani'] ? 1 : 0);
                            if ($jmlHewani < $minimalHewani) {
                                continue;
                            }

                            $giziHari = $giziService->hitungHari($trio, $anak, $usiaBulan);
                            $kombKey = implode(',', $giziHari['kelompok_ada']);

                            $kandidatHari[] = [
                                'menu' => $trio,
                                'total' => $trio[0]['biaya'] + $trio[1]['biaya'] + $trio[2]['biaya'],
                                'ids' => $ids,
                                'gizi_hari' => $giziHari,
                                'ulang_kelompok' => in_array($kombKey, $kombinasiKelompokTerpakai, true),
                                'komb_key' => $kombKey,
                            ];
                        }
                    }
                }

                // Fallback jika aturan ketat tidak menghasilkan kandidat
                if (empty($kandidatHari) && count($kandidatResep) >= 3) {
                    $peringatan[] = "Hari ke-{$h}: variasi dibatasi karena jumlah resep terbatas.";
                    $trio = array_slice($kandidatResep, 0, 3);
                    $kandidatHari[] = [
                        'menu' => $trio,
                        'total' => $trio[0]['biaya'] + $trio[1]['biaya'] + $trio[2]['biaya'],
                        'ids' => [$trio[0]['id'], $trio[1]['id'], $trio[2]['id']],
                        'gizi_hari' => $giziService->hitungHari($trio, $anak, $usiaBulan),
                        'ulang_kelompok' => false,
                        'komb_key' => '',
                    ];
                } elseif (empty($kandidatHari)) {
                    $peringatan[] = "Hari ke-{$h}: tidak ada kombinasi menu yang tersedia.";

                    continue;
                }

                $kandidatLolos = array_values(array_filter($kandidatHari, fn ($k) => $this->memenuhiSyaratGizi($k['gizi_hari'])));
                if (! empty($kandidatLolos)) {
                    $kandidatHari = $kandidatLolos;
                } else {
                    $peringatan[] = "Hari ke-{$h}: belum ada kombinasi yang memenuhi syarat energi dan 5 kelompok pangan.";
                }

                // Prioritaskan kombinasi yang estimasi belanja warungnya masuk anggaran harian
                $kandidatMasukBelanja = array_values(array_filter(
                    $kandidatHari,
                    fn ($k) => ($this->susunBelanjaWarung($k['menu'])['total_belanja_warung'] ?? 0) <= $nominalAnggaran
                ));
                if (! empty($kandidatMasukBelanja)) {
                    $kandidatHari = $kandidatMasukBelanja;
                }

                // Utamakan yang tidak mengulang kombinasi kelompok persis sama
                usort($kandidatHari, fn ($a, $b) => $a['ulang_kelompok'] <=> $b['ulang_kelompok']);
                $kandidatHari = $this->peringkatKombinasi($kandidatHari);
                $terpilih = $kandidatHari[$rotasi % count($kandidatHari)];

                foreach ($terpilih['ids'] as $rid) {
                    $pakaiCount[$rid] = ($pakaiCount[$rid] ?? 0) + 1;
                }
                $kemarinIds = $terpilih['ids'];
                if ($terpilih['komb_key'] !== '') {
                    $kombinasiKelompokTerpakai[] = $terpilih['komb_key'];
                }

                $semuaMenuMingguan = array_merge($semuaMenuMingguan, $terpilih['menu']);
                $hariList[] = [
                    'hari_ke' => $h,
                    'menu' => $terpilih['menu'],
                    'total_biaya' => $terpilih['total'],
                    'melebihi_anggaran' => $terpilih['total'] > $nominalAnggaran,
                    'gizi' => $terpilih['gizi_hari'],
                    'syarat_gizi_terpenuhi' => $this->memenuhiSyaratGizi($terpilih['gizi_hari']),
                ];
            }

            $totalSkor = array_sum(array_map(fn ($d) => $d['gizi']['skor_keragaman'] ?? 0, $hariList));
            $jumlahHari = count($hariList);
            $rataSkor = $jumlahHari > 0 ? round($totalSkor / $jumlahHari, 1) : 0.0;
            $hariCapai5 = count(array_filter($hariList, fn ($d) => ($d['gizi']['skor_keragaman'] ?? 0) >= 5));

            $belanjaMingguan = $this->susunBelanjaWarung($semuaMenuMingguan);

            return [
                'tersedia' => true,
                'hari' => $hariList,
                'rata_skor_keragaman' => $rataSkor,
                'hari_mencapai_5_kelompok' => $hariCapai5,
                'belanja_mingguan' => $belanjaMingguan,
                'anggaran_harian' => $nominalAnggaran,
                'peringatan' => array_values(array_unique($peringatan)),
            ];
        });
    }
}
