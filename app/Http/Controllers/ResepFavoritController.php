<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\RecipeTemplate;
use App\Models\ResepFavorit;
use App\Services\AnakAktif;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ResepFavoritController extends Controller
{
    public function __construct(
        protected AnakAktif $anakAktif
    ) {}

    public function index(): View
    {
        $child = $this->anakAktif->untuk(Auth::user());
        $alergiAnak = array_values(array_filter(array_map('strtolower', $child?->alergi ?? [])));

        $favoritList = $child
            ? $child->resepFavorit()
                ->with('recipe.ingredients.food')
                ->whereHas('recipe', fn ($q) => $q->where('status_validasi', true))
                ->get()
                ->filter(function ($fav) use ($alergiAnak): bool {
                    foreach ($fav->recipe->ingredients as $ing) {
                        if ($ing->food?->alergen && in_array(strtolower($ing->food->alergen), $alergiAnak, true)) {
                            return false;
                        }
                    }

                    return true;
                })
                ->values()
            : collect();

        return view('katalog-resep.favorit', compact('child', 'favoritList'));
    }

    public function store(Request $request, RecipeTemplate $resep): RedirectResponse
    {
        $child = $request->filled('child_id')
            ? Child::findOrFail((int) $request->input('child_id'))
            : $this->anakAktif->untuk(Auth::user());

        abort_if(! $child, 404);
        Gate::authorize('update', $child);
        abort_unless($resep->status_validasi, 404);

        ResepFavorit::firstOrCreate([
            'child_id' => $child->id,
            'recipe_id' => $resep->id,
        ]);

        return back()->with('success', 'Resep disimpan ke daftar favorit.');
    }

    public function destroy(Request $request, RecipeTemplate $resep): RedirectResponse
    {
        $child = $request->filled('child_id')
            ? Child::findOrFail((int) $request->input('child_id'))
            : $this->anakAktif->untuk(Auth::user());

        abort_if(! $child, 404);
        Gate::authorize('update', $child);

        ResepFavorit::where('child_id', $child->id)
            ->where('recipe_id', $resep->id)
            ->delete();

        return back()->with('success', 'Resep dihapus dari daftar favorit.');
    }
}
