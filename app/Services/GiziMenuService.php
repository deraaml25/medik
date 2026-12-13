<?php

namespace App\Services;

use App\Models\Child;
use App\Models\Food;
use App\Models\RecipeTemplate;
use App\Support\Gizi;

class GiziMenuService
{
    /**
     * Hitung perkiraan kandungan gizi satu bahan untuk berat tertentu (gram).
     * Asumsi: nilai di tabel foods adalah per 100 g bagian yang dapat dimakan.
     * // TODO-AHLI-GIZI: pastikan apakah nilai TKPI yang dipakai mentah atau matang dan apakah perlu faktor BDD.
     *
     * @return array{energi: float, protein: float, zat_besi: float, seng: float, vitamin_a: float}
     */
    public function hitungBahan(Food $food, float $gram): array
    {
        $faktor = $gram / 100.0;

        return [
            'energi' => round((float) $food->energi * $faktor, 1),
            'protein' => round((float) $food->protein * $faktor, 2),
            'zat_besi' => round((float) $food->zat_besi * $faktor, 2),
            'seng' => round((float) $food->seng * $faktor, 2),
            'vitamin_a' => round((float) $food->vitamin_a * $faktor, 1), // mcg RE
        ];
    }

    /**
     * Hitung perkiraan total gizi satu resep per porsi dengan faktor porsi.
     *
     * @return array{energi: float, protein: float, zat_besi: float, seng: float, vitamin_a: float, kelompok_who: array<int, string>, bahan_diabaikan: array<int, string>}
     */
    public function hitungResep(RecipeTemplate $resep, float $faktorPorsi = 1.0): array
    {
        $resep->loadMissing('ingredients.food');

        $energi = 0.0;
        $protein = 0.0;
        $zatBesi = 0.0;
        $seng = 0.0;
        $vitaminA = 0.0;
        $kelompok = [];
        $diabaikan = [];

        foreach ($resep->ingredients as $ing) {
            $food = $ing->food;
            if (! $food) {
                continue;
            }

            $gram = (float) ($ing->gram_dasar_6_8_bulan ?? 0) * $faktorPorsi;
            $gizi = $this->hitungBahan($food, $gram);
            $energi += $gizi['energi'];
            $protein += $gizi['protein'];
            $zatBesi += $gizi['zat_besi'];
            $seng += $gizi['seng'];
            $vitaminA += $gizi['vitamin_a'];

            if ($food->kelompok_who !== null && $food->kelompok_who !== '') {
                $kelompok[] = $food->kelompok_who;
            } elseif (! $food->bukan_kelompok) {
                $diabaikan[] = $food->nama;
            }
        }

        return [
            'energi' => round($energi, 1),
            'protein' => round($protein, 1),
            'zat_besi' => round($zatBesi, 1),
            'seng' => round($seng, 1),
            'vitamin_a' => round($vitaminA, 1),
            'kelompok_who' => array_values(array_unique($kelompok)),
            'bahan_diabaikan' => array_values(array_unique($diabaikan)),
        ];
    }

    /**
     * Hitung perkiraan total gizi dan keragaman pangan (MDD, R2) untuk 3 menu dalam sehari.
     *
     * @param  array<int, array<string, mixed>>  $tigaMenu
     * @return array{
     *     energi: float,
     *     protein: float,
     *     zat_besi: float,
     *     seng: float,
     *     vitamin_a: float,
     *     target_energi_mpasi: int|null,
     *     persen_target_energi: float|null,
     *     persen_akg: array{protein: float, zat_besi: float, seng: float, vitamin_a: float}|null,
     *     skor_keragaman: int,
     *     kelompok_ada: array<int, string>,
     *     kelompok_belum: array<int, string>,
     *     flag_pangan_hewani: bool,
     *     bahan_diabaikan: array<int, string>
     * }
     */
    public function hitungHari(array $tigaMenu, Child $anak, float $usiaBulan): array
    {
        $energi = 0.0;
        $protein = 0.0;
        $zatBesi = 0.0;
        $seng = 0.0;
        $vitaminA = 0.0;
        $kelompokAda = [];
        $bahanDiabaikan = [];

        foreach ($tigaMenu as $menu) {
            if (isset($menu['gizi'])) {
                $energi += (float) ($menu['gizi']['energi'] ?? 0);
                $protein += (float) ($menu['gizi']['protein'] ?? 0);
                $zatBesi += (float) ($menu['gizi']['zat_besi'] ?? 0);
                $seng += (float) ($menu['gizi']['seng'] ?? 0);
                $vitaminA += (float) ($menu['gizi']['vitamin_a'] ?? 0);
                $kelompokAda = array_merge($kelompokAda, $menu['gizi']['kelompok_who'] ?? []);
                $bahanDiabaikan = array_merge($bahanDiabaikan, $menu['gizi']['bahan_diabaikan'] ?? []);
            }
        }

        // R2: +1 kelompok 'asi' bila anak masih mendapat ASI
        if ($anak->masih_asi) {
            $kelompokAda[] = 'asi'; // R2
        }

        $kelompokAda = array_values(array_unique($kelompokAda));
        $semuaKelompok = array_keys(config('gizi.kelompok_who', [])); // R2
        $kelompokBelum = array_values(array_diff($semuaKelompok, $kelompokAda));

        // R3, R4: pangan hewani harian (daging_ikan atau telur)
        $flagHewani = in_array('daging_ikan', $kelompokAda, true) || in_array('telur', $kelompokAda, true); // R3, R4

        $targetEnergi = Gizi::targetEnergiMpasi($usiaBulan); // R6
        $persenEnergi = $targetEnergi !== null && $targetEnergi > 0
            ? round(($energi / $targetEnergi) * 100, 1)
            : null;

        $akg = Gizi::akgUntuk($usiaBulan); // R1
        $persenAkg = null;
        if ($akg !== null) {
            $persenAkg = [
                'protein' => round(($protein / $akg['protein_g']) * 100, 1), // R1
                'zat_besi' => round(($zatBesi / $akg['zat_besi_mg']) * 100, 1), // R1
                'seng' => round(($seng / $akg['seng_mg']) * 100, 1), // R1
                'vitamin_a' => round(($vitaminA / $akg['vitamin_a_mcg']) * 100, 1), // R1
            ];
        }

        return [
            'energi' => round($energi, 1),
            'protein' => round($protein, 1),
            'zat_besi' => round($zatBesi, 1),
            'seng' => round($seng, 1),
            'vitamin_a' => round($vitaminA, 1),
            'target_energi_mpasi' => $targetEnergi,
            'persen_target_energi' => $persenEnergi,
            'persen_akg' => $persenAkg,
            'skor_keragaman' => count($kelompokAda), // R2
            'kelompok_ada' => $kelompokAda,
            'kelompok_belum' => $kelompokBelum,
            'flag_pangan_hewani' => $flagHewani,
            'bahan_diabaikan' => array_values(array_unique($bahanDiabaikan)),
        ];
    }
}
