<?php

namespace App\Services;

use App\Models\Child;
use App\Models\RecipeTemplate;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class KatalogResepService
{
    public function __construct(
        protected GiziMenuService $giziService,
        protected RekomendasiMenuService $menuService
    ) {}

    public function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function cariResep(?Child $child, float $usiaBulan, array $filters = []): LengthAwarePaginator
    {
        $query = RecipeTemplate::with(['ingredients.food.latestPrice'])
            ->where('status_validasi', true);

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $escaped = '%'.$this->escapeLike($q).'%';
            $query->where(function ($sub) use ($escaped): void {
                $sub->where('nama', 'like', $escaped)
                    ->orWhereHas('ingredients.food', function ($fq) use ($escaped): void {
                        $fq->where('nama', 'like', $escaped);
                    });
            });
        }

        $semuaUsia = (bool) ($filters['semua_usia'] ?? false);
        if (! $semuaUsia) {
            $query->where('usia_min_bulan', '<=', $usiaBulan);
        }

        $tekstur = trim((string) ($filters['tekstur'] ?? ''));
        if ($tekstur !== '' && in_array($tekstur, ['lumat', 'lembik', 'keluarga'], true)) {
            $query->where('tekstur', $tekstur);
        }

        $kelompokWho = trim((string) ($filters['kelompok_who'] ?? ''));
        if ($kelompokWho !== '') {
            $query->whereHas('ingredients.food', function ($fq) use ($kelompokWho): void {
                $fq->where('kelompok_who', $kelompokWho);
            });
        }

        $alergiAnak = array_values(array_filter(array_map('strtolower', $child?->alergi ?? [])));
        $filterAlergen = trim((string) ($filters['alergen'] ?? ''));
        if ($filterAlergen !== '') {
            $alergiAnak[] = strtolower($filterAlergen);
            $alergiAnak = array_values(array_unique($alergiAnak));
        }

        if (! empty($alergiAnak)) {
            $query->whereDoesntHave('ingredients.food', function ($fq) use ($alergiAnak): void {
                $fq->whereIn('alergen', $alergiAnak);
            });
        }

        return $query->orderBy('nama')->paginate(12)->withQueryString();
    }

    /**
     * @return array<string, mixed>
     */
    public function detailResep(RecipeTemplate $resep, ?Child $child, float $usiaBulan): array
    {
        $resep->loadMissing('ingredients.food.latestPrice');
        $faktor = $usiaBulan >= 6.0 ? $this->menuService->getFaktorPorsi($usiaBulan) : 1.0;
        $alergiAnak = array_values(array_filter(array_map('strtolower', $child?->alergi ?? [])));

        $bahan = [];
        $totalBiaya = 0.0;
        $kelompokWho = [];
        $alergenCocok = [];
        $mengandungMadu = false;

        foreach ($resep->ingredients as $ing) {
            $food = $ing->food;
            if (! $food) {
                continue;
            }

            if ($food->alergen && in_array(strtolower($food->alergen), $alergiAnak, true)) {
                $alergenCocok[] = $food->alergen;
            }
            if ($food->mengandung_madu ?? false) {
                $mengandungMadu = true;
            }
            if ($food->kelompok_who) {
                $kelompokWho[] = $food->kelompok_who;
            }

            $gram = $ing->gram_dasar_6_8_bulan * $faktor;
            $harga100g = $food->latestPrice?->harga_per_100g;
            $biaya = $harga100g !== null ? round(($gram * $harga100g) / 100.0) : null;
            if ($biaya !== null) {
                $totalBiaya += $biaya;
            }

            $bahan[] = [
                'nama' => $food->nama,
                'gram' => round($gram),
                'urt' => $this->menuService->formatUrt($food->kode, $gram),
                'biaya' => $biaya,
                'alergen' => $food->alergen,
            ];
        }

        return [
            'resep' => $resep,
            'bahan' => $bahan,
            'total_biaya' => $totalBiaya,
            'gizi' => $this->giziService->hitungResep($resep, $faktor),
            'kelompok_who' => array_values(array_unique($kelompokWho)),
            'alergen_cocok' => array_values(array_unique($alergenCocok)),
            'belum_sesuai_usia' => $resep->usia_min_bulan > $usiaBulan,
            'peringatan_madu' => $mengandungMadu && $usiaBulan < 12.0,
            'faktor_porsi' => $faktor,
        ];
    }
}
