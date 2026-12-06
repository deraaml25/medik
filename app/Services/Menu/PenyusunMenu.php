<?php

namespace App\Services\Menu;

use App\Models\Child;
use App\Models\FoodLog;
use App\Models\RecipeTemplate;
use App\Services\GiziMenuService;
use Illuminate\Support\Facades\Log;

class PenyusunMenu
{
    public function __construct(
        protected GiziMenuService $giziService
    ) {}

    /**
     * Saring seluruh resep tervalidasi dalam satu tempat (alergi, madu < 12 bln, biaya, gizi).
     *
     * @param  array<int, string>  $alergi
     * @return array<int, array<string, mixed>>
     */
    public function saringKandidat(
        array $alergi,
        float $usiaBulan,
        float $faktor,
        callable $formatUrt
    ): array {
        $resepList = RecipeTemplate::with(['ingredients.food.latestPrice'])
            ->where('status_validasi', true)
            ->get();

        $tersaring = [];
        foreach ($resepList as $r) {
            $kandidat = $this->bangunKandidat($r, $alergi, $usiaBulan, $faktor, $formatUrt);
            if ($kandidat !== null) {
                $tersaring[] = $kandidat;
            }
        }

        return $tersaring;
    }

    /**
     * Susun kombinasi 3 menu untuk 1 hari menggunakan pendekatan greedy/top-K (K = 30).
     *
     * @param  array<int, array<string, mixed>>  $kandidat
     * @return array<string, mixed>
     */
    public function susunHari(
        array $kandidat,
        Child $child,
        float $usiaBulan,
        int $minimalHewani,
        int $nominalAnggaran,
        int $rotasi = 0
    ): array {
        $hewaniList = array_values(array_filter($kandidat, fn ($r) => $r['hewani']));
        $nabatiList = array_values(array_filter($kandidat, fn ($r) => ! $r['hewani']));
        usort($hewaniList, fn ($a, $b) => $a['biaya'] <=> $b['biaya']);
        usort($nabatiList, fn ($a, $b) => $a['biaya'] <=> $b['biaya']);

        $menuMinimum = $this->bangunMenuMinimum($hewaniList, $nabatiList, $minimalHewani);
        $anggaranMinimum = array_sum(array_column($menuMinimum, 'biaya'));

        if ($nominalAnggaran < $anggaranMinimum || empty($menuMinimum)) {
            return [
                'menu' => $menuMinimum,
                'anggaran_minimum' => $anggaranMinimum,
            ];
        }

        $pool = array_merge(array_slice($hewaniList, 0, 15), array_slice($nabatiList, 0, 15));
        $kombinasiValid = $this->cariKandidatKombinasi($pool, $child, $usiaBulan, $minimalHewani, $nominalAnggaran, 30);

        if (empty($kombinasiValid)) {
            return [
                'menu' => $menuMinimum,
                'anggaran_minimum' => $anggaranMinimum,
            ];
        }

        $kombinasiValid = $this->peringkatKombinasi($kombinasiValid, $this->resepSeringDitolakIds($child));
        $variasi = $this->pilihVariasi($kombinasiValid);
        $pilihan = $variasi[$rotasi % count($variasi)];

        return [
            'menu' => $pilihan['menu'],
            'anggaran_minimum' => $anggaranMinimum,
        ];
    }

    /**
     * Peringkat kombinasi menu harian.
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
                    return $tolakA <=> $tolakB;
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
     * @param  array<int, string>  $alergi
     * @return array<string, mixed>|null
     */
    private function bangunKandidat(RecipeTemplate $r, array $alergi, float $usiaBulan, float $faktor, callable $formatUrt): ?array
    {
        $adaAlergen = false;
        $mengandungMadu = false;
        $mengandungHewani = false;
        $totalBiaya = 0.0;
        $detailBahan = [];

        foreach ($r->ingredients as $ing) {
            $food = $ing->food;
            if (! $food) {
                continue;
            }
            if ($food->alergen && in_array(strtolower($food->alergen), array_map('strtolower', $alergi), true)) {
                $adaAlergen = true;
                break;
            }
            if ($food->mengandung_madu ?? false) {
                $mengandungMadu = true;
            }
            if ($food->hewani) {
                $mengandungHewani = true;
            }

            if (! $food->latestPrice) {
                Log::warning("Bahan pangan tanpa harga: {$food->nama} ({$food->kode})");

                return null;
            }

            $hargaPer100g = $food->latestPrice->harga_per_100g;
            $gram = $ing->gram_dasar_6_8_bulan * $faktor;
            $biaya = ($gram * $hargaPer100g) / 100.0;
            $totalBiaya += $biaya;

            $detailBahan[] = [
                'food_id' => $food->id,
                'kode' => $food->kode,
                'nama' => $food->nama,
                'gram' => round($gram),
                'urt' => $formatUrt($food->kode, $gram),
                'biaya' => round($biaya),
                'harga_100g' => $hargaPer100g,
                'hewani' => $food->hewani,
                'kelompok_who' => $food->kelompok_who,
                'mengandung_telur' => (bool) ($food->mengandung_telur ?? false),
                'mengandung_kacang_utuh' => (bool) ($food->mengandung_kacang_utuh ?? false),
            ];
        }

        if ($adaAlergen || ($usiaBulan < 12.0 && $mengandungMadu)) {
            return null;
        }

        return [
            'id' => $r->id,
            'nama' => $r->nama,
            'langkah' => $r->langkah,
            'hewani' => $mengandungHewani,
            'biaya' => round($totalBiaya),
            'bahan' => $detailBahan,
            'gizi' => $this->giziService->hitungResep($r, $faktor),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $hewaniList
     * @param  array<int, array<string, mixed>>  $nabatiList
     * @return array<int, array<string, mixed>>
     */
    private function bangunMenuMinimum(array $hewaniList, array $nabatiList, int $minimalHewani): array
    {
        $menu = [];
        $hCount = 0;

        for ($i = 0; $i < $minimalHewani && $i < count($hewaniList); $i++) {
            $menu[] = $hewaniList[$i];
            $hCount++;
        }

        $nIdx = 0;
        while (count($menu) < 3 && $nIdx < count($nabatiList)) {
            $menu[] = $nabatiList[$nIdx++];
        }

        $hIdx = $hCount;
        while (count($menu) < 3 && $hIdx < count($hewaniList)) {
            $menu[] = $hewaniList[$hIdx++];
        }

        return $menu;
    }

    /**
     * @param  array<int, array<string, mixed>>  $pool
     * @return array<int, array<string, mixed>>
     */
    private function cariKandidatKombinasi(
        array $pool,
        Child $child,
        float $usiaBulan,
        int $minimalHewani,
        int $nominalAnggaran,
        int $batasKandidat
    ): array {
        $kombinasi = [];
        $n = count($pool);

        for ($i = 0; $i < $n && count($kombinasi) < $batasKandidat; $i++) {
            for ($j = $i + 1; $j < $n && count($kombinasi) < $batasKandidat; $j++) {
                for ($k = $j + 1; $k < $n && count($kombinasi) < $batasKandidat; $k++) {
                    $trio = [$pool[$i], $pool[$j], $pool[$k]];
                    $jmlHewani = ($trio[0]['hewani'] ? 1 : 0) + ($trio[1]['hewani'] ? 1 : 0) + ($trio[2]['hewani'] ? 1 : 0);
                    if ($jmlHewani < $minimalHewani) {
                        continue;
                    }
                    $total = $trio[0]['biaya'] + $trio[1]['biaya'] + $trio[2]['biaya'];
                    if ($total <= $nominalAnggaran) {
                        usort($trio, fn ($a, $b) => ($b['hewani'] <=> $a['hewani']) ?: ($b['biaya'] <=> $a['biaya']));
                        $kombinasi[] = [
                            'menu' => $trio,
                            'total' => $total,
                            'ids' => [$trio[0]['id'], $trio[1]['id'], $trio[2]['id']],
                            'gizi_hari' => $this->giziService->hitungHari($trio, $child, $usiaBulan),
                        ];
                    }
                }
            }
        }

        return $kombinasi;
    }

    /**
     * @param  array<int, array<string, mixed>>  $kombinasiValid
     * @return array<int, array<string, mixed>>
     */
    private function pilihVariasi(array $kombinasiValid): array
    {
        $variasi = [$kombinasiValid[0]];
        foreach ($kombinasiValid as $komb) {
            if (count($variasi) >= 12) {
                break;
            }
            $mirip = false;
            foreach ($variasi as $ada) {
                if (count(array_intersect($komb['ids'], $ada['ids'])) >= 2) {
                    $mirip = true;
                    break;
                }
            }
            if (! $mirip) {
                $variasi[] = $komb;
            }
        }

        return $variasi;
    }

    /**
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
}
