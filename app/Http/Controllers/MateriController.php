<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Materi;
use App\Models\MateriTersimpan;
use App\Services\AnakAktif;
use App\Services\KatalogResepService;
use App\Services\ZScoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MateriController extends Controller
{
    public function __construct(
        protected AnakAktif $anakAktif,
        protected ZScoreService $zScoreService,
        protected KatalogResepService $katalogService
    ) {}

    public function index(Request $request): View
    {
        $child = $this->anakAktif->untuk(Auth::user());
        $usiaBulan = $child
            ? $this->zScoreService->hitungUsiaBulan($child->tanggal_lahir->format('Y-m-d'), today()->format('Y-m-d'))
            : 6.0;

        $query = Materi::query()
            ->where('status_validasi', true)
            ->whereNotNull('dipublikasikan_pada')
            ->where('dipublikasikan_pada', '<=', now());

        $q = trim((string) $request->input('q', ''));
        if ($q !== '') {
            $escaped = '%'.$this->katalogService->escapeLike($q).'%';
            $query->where(function ($sub) use ($escaped): void {
                $sub->where('judul', 'like', $escaped)
                    ->orWhere('ringkasan', 'like', $escaped);
            });
        }

        $kategori = trim((string) $request->input('kategori', ''));
        if ($kategori !== '') {
            $query->where('kategori', $kategori);
        }

        if ($request->boolean('sesuai_usia') && $child) {
            $query->where('usia_min_bulan', '<=', $usiaBulan)
                ->where(function ($sub) use ($usiaBulan): void {
                    $sub->whereNull('usia_maks_bulan')
                        ->orWhere('usia_maks_bulan', '>=', $usiaBulan);
                });
        }

        $materiList = $query->orderByDesc('dipublikasikan_pada')->paginate(12)->withQueryString();
        $filters = $request->only(['q', 'kategori', 'sesuai_usia']);

        return view('materi.index', compact('child', 'usiaBulan', 'materiList', 'filters'));
    }

    public function show(Materi $materi): View
    {
        abort_unless($materi->status_validasi && $materi->dipublikasikan_pada !== null && $materi->dipublikasikan_pada->lte(now()), 404);

        $child = $this->anakAktif->untuk(Auth::user());
        $materi->load('validator:id,name');

        return view('materi.show', compact('child', 'materi'));
    }

    public function tersimpan(): View
    {
        $child = $this->anakAktif->untuk(Auth::user());
        $tersimpanList = $child
            ? $child->materiTersimpan()
                ->with('materi')
                ->whereHas('materi', fn ($q) => $q->where('status_validasi', true)->whereNotNull('dipublikasikan_pada'))
                ->get()
            : collect();

        return view('materi.tersimpan', compact('child', 'tersimpanList'));
    }

    public function simpan(Request $request, Materi $materi): RedirectResponse
    {
        $child = $request->filled('child_id')
            ? Child::findOrFail((int) $request->input('child_id'))
            : $this->anakAktif->untuk(Auth::user());

        abort_if(! $child, 404);
        Gate::authorize('update', $child);
        abort_unless($materi->status_validasi && $materi->dipublikasikan_pada !== null, 404);

        MateriTersimpan::firstOrCreate([
            'child_id' => $child->id,
            'materi_id' => $materi->id,
        ]);

        return back()->with('success', 'Materi disimpan.');
    }

    public function hapusSimpan(Request $request, Materi $materi): RedirectResponse
    {
        $child = $request->filled('child_id')
            ? Child::findOrFail((int) $request->input('child_id'))
            : $this->anakAktif->untuk(Auth::user());

        abort_if(! $child, 404);
        Gate::authorize('update', $child);

        MateriTersimpan::where('child_id', $child->id)
            ->where('materi_id', $materi->id)
            ->delete();

        return back()->with('success', 'Materi dihapus dari daftar tersimpan.');
    }
}
