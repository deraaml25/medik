<?php

namespace App\Http\Controllers;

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
        protected RekomendasiMenuService $menuService
    ) {}

    public function index(Request $request): View
    {
        $user = Auth::user();
        $child = $user->children()->with(['latestMeasurement.nutritionStatus', 'measurements.nutritionStatus', 'budget'])->first();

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
                    'tipe' => $latest->nutritionStatus->tipe ?? [],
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

        return view('dashboard', compact('child', 'analysis', 'measurements', 'budgetNominal', 'usiaBulan', 'indikatorGrafik', 'dataBasi', 'hariSejakUkur', 'reminders', 'grafikData'));
    }
}
