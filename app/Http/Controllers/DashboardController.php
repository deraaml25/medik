<?php

namespace App\Http\Controllers;

use App\Models\Materi;
use App\Models\RecipeTemplate;
use App\Services\AnakAktif;
use App\Services\GrafikPertumbuhanService;
use App\Services\NutrisiService;
use App\Services\RekomendasiMenuService;
use App\Services\ZScoreService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected ZScoreService $zScoreService,
        protected NutrisiService $nutrisiService,
        protected RekomendasiMenuService $menuService,
        protected AnakAktif $anakAktif
    ) {}

    public function index(Request $request): View
    {
        $user = Auth::user();
        $child = $this->anakAktif->untuk($user, ['latestMeasurement.nutritionStatus', 'measurements.nutritionStatus', 'budget']);

        $analysis = null;
        $measurements = collect();
        $usiaBulan = 0.0;
        $hariSejakUkur = 0;
        $dataBasi = false;

        if ($child) {
            $measurements = $child->measurements;
            $latest = $child->latestMeasurement;

            // Tampilan usia di dashboard mengikuti usia anak HARI INI
            $usiaBulan = $this->zScoreService->hitungUsiaBulan(
                $child->tanggal_lahir->format('Y-m-d'),
                today()->format('Y-m-d')
            );

            if ($latest && $latest->nutritionStatus) {
                $hariSejakUkur = max(0, (int) $latest->tanggal->copy()->startOfDay()->diffInDays(today(), false));
                $dataBasi = $hariSejakUkur > NutrisiService::BATAS_DATA_BASI_HARI;

                // Z-score dan kategori tetap diambil dari pengukuran terakhir
                $analysis = [
                    'usia_bulan' => $usiaBulan,
                    'tanggal_ukur' => $latest->tanggal,
                    'z_bbu' => $latest->nutritionStatus->z_bbu,
                    'z_tbu' => $latest->nutritionStatus->z_tbu,
                    'z_bbtb' => $latest->nutritionStatus->z_bbtb,
                    'kategori' => $latest->nutritionStatus->kategori,
                    'level' => $latest->nutritionStatus->level,
                    'kat_bbu' => $this->nutrisiService->klasifikasiBbu($latest->nutritionStatus->z_bbu),
                    'kat_tbu' => $this->nutrisiService->klasifikasiTbu($latest->nutritionStatus->z_tbu),
                    'kat_bbtb' => $this->nutrisiService->klasifikasiBbtb($latest->nutritionStatus->z_bbtb),
                ];
            }
        }

        $budgetNominal = $child && $child->budget ? $child->budget->nominal_harian : 25000;
        $indikatorGrafik = $request->query('indikator', 'bb'); // 'bb' atau 'tb'
        $reminders = $child
            ? $child->reminders()->whereNull('selesai_pada')->orderBy('jatuh_tempo')->limit(5)->get()
            : collect();

        $grafikData = $child
            ? (new GrafikPertumbuhanService($this->zScoreService))->siapkanData($child, $measurements, $indikatorGrafik)
            : ['lms_rows' => collect(), 'titik_anak' => []];

        $materiRekomendasi = collect();
        $resepRekomendasi = collect();
        if ($child) {
            $materiRekomendasi = Materi::query()
                ->where('status_validasi', true)
                ->whereNotNull('dipublikasikan_pada')
                ->where('dipublikasikan_pada', '<=', now())
                ->where('usia_min_bulan', '<=', $usiaBulan)
                ->where(function ($q) use ($usiaBulan): void {
                    $q->whereNull('usia_maks_bulan')->orWhere('usia_maks_bulan', '>=', $usiaBulan);
                })
                ->orderByDesc('dipublikasikan_pada')
                ->limit(3)
                ->get(['id', 'judul', 'slug', 'kategori', 'ringkasan']);

            if ($usiaBulan >= 6.0) {
                $alergiAnak = array_values(array_filter(array_map('strtolower', $child->alergi ?? [])));
                $favoritResep = $child->resepFavorit()
                    ->with('recipe:id,nama,tekstur,usia_min_bulan,status_validasi')
                    ->whereHas('recipe', function ($q) use ($usiaBulan, $alergiAnak): void {
                        $q->where('status_validasi', true)->where('usia_min_bulan', '<=', $usiaBulan);
                        if (! empty($alergiAnak)) {
                            $q->whereDoesntHave('ingredients.food', fn ($fq) => $fq->whereIn('alergen', $alergiAnak));
                        }
                    })
                    ->limit(3)
                    ->get()
                    ->pluck('recipe')
                    ->filter();

                $resepRekomendasi = $favoritResep->isNotEmpty()
                    ? $favoritResep
                    : RecipeTemplate::query()
                        ->where('status_validasi', true)
                        ->where('usia_min_bulan', '<=', $usiaBulan)
                        ->when(! empty($alergiAnak), fn ($q) => $q->whereDoesntHave('ingredients.food', fn ($fq) => $fq->whereIn('alergen', $alergiAnak)))
                        ->orderBy('nama')
                        ->limit(3)
                        ->get(['id', 'nama', 'tekstur', 'usia_min_bulan']);
            }
        }

        return view('dashboard', compact('child', 'analysis', 'measurements', 'budgetNominal', 'usiaBulan', 'indikatorGrafik', 'dataBasi', 'hariSejakUkur', 'reminders', 'grafikData', 'materiRekomendasi', 'resepRekomendasi'));
    }
}
