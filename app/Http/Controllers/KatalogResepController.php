<?php

namespace App\Http\Controllers;

use App\Models\RecipeTemplate;
use App\Services\AnakAktif;
use App\Services\KatalogResepService;
use App\Services\ZScoreService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class KatalogResepController extends Controller
{
    public function __construct(
        protected AnakAktif $anakAktif,
        protected ZScoreService $zScoreService,
        protected KatalogResepService $katalogService
    ) {}

    public function index(Request $request): View
    {
        $user = Auth::user();
        $child = $this->anakAktif->untuk($user);
        $usiaBulan = $child
            ? $this->zScoreService->hitungUsiaBulan($child->tanggal_lahir->format('Y-m-d'), today()->format('Y-m-d'))
            : 6.0;

        $bisaMpasi = ! $child || $usiaBulan >= 6.0;
        $filters = $request->only(['q', 'tekstur', 'kelompok_who', 'alergen', 'semua_usia']);
        $resepList = $bisaMpasi
            ? $this->katalogService->cariResep($child, $usiaBulan, $filters)
            : null;

        return view('katalog-resep.index', compact('child', 'usiaBulan', 'bisaMpasi', 'resepList', 'filters'));
    }

    public function show(RecipeTemplate $resep): View
    {
        abort_unless($resep->status_validasi, 404);

        $user = Auth::user();
        $child = $this->anakAktif->untuk($user);
        $usiaBulan = $child
            ? $this->zScoreService->hitungUsiaBulan($child->tanggal_lahir->format('Y-m-d'), today()->format('Y-m-d'))
            : 6.0;

        $detail = $this->katalogService->detailResep($resep, $child, $usiaBulan);

        return view('katalog-resep.show', array_merge($detail, compact('child', 'usiaBulan')));
    }
}
