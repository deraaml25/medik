<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\FoodLog;
use App\Services\FoodLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FoodLogController extends Controller
{
    public function store(Request $request, FoodLogService $foodLogService): RedirectResponse
    {
        $validated = $request->validate([
            'child_id' => ['required', 'integer', 'exists:children,id'],
            'tanggal' => ['nullable', 'date'],
            'waktu_makan' => ['required', 'in:pagi,siang,malam,selingan'],
            'recipe_id' => ['nullable', 'integer', 'exists:recipe_templates,id'],
            'deskripsi_bebas' => ['nullable', 'string', 'max:200'],
            'kelompok_manual' => ['nullable', 'array'],
            'kelompok_manual.*' => ['string'],
            'porsi_habis' => ['required', 'in:habis,setengah,sedikit,menolak'],
            'reaksi' => ['nullable', 'in:tidak_ada,ruam,muntah,diare,bengkak,sesak'],
            'catatan' => ['nullable', 'string', 'max:300'],
        ]);

        $child = Child::findOrFail($validated['child_id']);
        Gate::authorize('update', $child);

        $log = FoodLog::create([
            'child_id' => $child->id,
            'tanggal' => $validated['tanggal'] ?? now()->toDateString(),
            'waktu_makan' => $validated['waktu_makan'],
            'recipe_id' => $validated['recipe_id'] ?? null,
            'deskripsi_bebas' => $validated['deskripsi_bebas'] ?? null,
            'kelompok_manual' => $validated['kelompok_manual'] ?? null,
            'porsi_habis' => $validated['porsi_habis'],
            'reaksi' => $validated['reaksi'] ?? 'tidak_ada',
            'catatan' => $validated['catatan'] ?? null,
        ]);

        $pesanReaksi = $foodLogService->pesanReaksi($log->reaksi);
        if ($pesanReaksi !== null) {
            return back()->with('success', 'Catatan makan tersimpan.')->with('reaksi_alert', $pesanReaksi);
        }

        return back()->with('success', 'Catatan makan hari ini berhasil disimpan.');
    }

    public function destroy(FoodLog $foodLog): RedirectResponse
    {
        Gate::authorize('update', $foodLog->child);
        $foodLog->delete();

        return back()->with('success', 'Catatan makan dihapus.');
    }
}
