<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Services\MenuHalamanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RecipeController extends Controller
{
    public function __construct(
        protected MenuHalamanService $menuHalamanService
    ) {}

    public function index(Request $request): View
    {
        $rotasi = (int) $request->query('rotasi', 0);
        $anggaranKustom = $request->has('anggaran') ? (int) $request->query('anggaran') : null;

        $data = $this->menuHalamanService->siapkanDataMenu(Auth::user(), $rotasi, $anggaranKustom);

        return view('resep.index', $data);
    }

    public function updateBudget(Request $request): RedirectResponse
    {
        $request->validate([
            'child_id' => ['required', 'exists:children,id'],
            'nominal_harian' => ['required', 'numeric', 'min:0'],
            'periode' => ['nullable', 'in:harian,mingguan'],
        ], [
            'nominal_harian.required' => 'Anggaran wajib diisi.',
            'nominal_harian.numeric' => 'Anggaran harus berupa angka.',
            'nominal_harian.min' => 'Anggaran tidak boleh bernilai negatif.',
        ]);

        $child = Auth::user()->children()->findOrFail($request->child_id);
        $periode = $request->input('periode', 'harian');
        $nominalHarian = $periode === 'mingguan'
            ? (int) round(((float) $request->nominal_harian) / 7)
            : (int) round((float) $request->nominal_harian);

        Budget::updateOrCreate(
            ['child_id' => $child->id],
            ['nominal_harian' => $nominalHarian]
        );

        session(['anggaran_periode' => $periode]);
        if ($periode === 'mingguan') {
            session(['anggaran_nominal_mingguan' => (int) round((float) $request->nominal_harian)]);
        } else {
            session()->forget('anggaran_nominal_mingguan');
        }

        return back()->with('success', 'Anggaran harian MP-ASI berhasil disimpan.');
    }
}
