<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Food;
use App\Models\Materi;
use App\Models\RecipeIngredient;
use App\Models\RecipeTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminKontenController extends Controller
{
    public function resepIndex(): View
    {
        $recipes = RecipeTemplate::with('ingredients.food')->orderByDesc('id')->get();

        return view('admin.resep.index', compact('recipes'));
    }

    public function resepCreate(): View
    {
        $foods = Food::orderBy('nama')->get();
        $resep = null;

        return view('admin.resep.form', compact('foods', 'resep'));
    }

    public function resepStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'langkah' => ['required', 'string'],
            'usia_min_bulan' => ['required', 'integer', 'min:6', 'max:24'],
            'tekstur' => ['required', 'in:lumat,lembik,keluarga'],
            'bahan' => ['required', 'array', 'min:1'],
            'bahan.*.food_id' => ['required', 'integer', 'exists:foods,id'],
            'bahan.*.gram' => ['required', 'numeric', 'gt:0'],
            'bahan.*.urt' => ['nullable', 'string', 'max:100'],
        ], [
            'bahan.required' => 'Resep wajib memiliki minimal 1 bahan.',
            'bahan.*.food_id.exists' => 'Bahan pangan yang dipilih tidak valid.',
            'bahan.*.gram.gt' => 'Takaran gram bahan harus lebih dari 0.',
        ]);

        $resep = DB::transaction(function () use ($validated): RecipeTemplate {
            $resep = RecipeTemplate::create([
                'nama' => $validated['nama'],
                'langkah' => $validated['langkah'],
                'usia_min_bulan' => $validated['usia_min_bulan'],
                'tekstur' => $validated['tekstur'],
                'status_validasi' => false, // Eksplisit false saat dibuat admin
            ]);

            foreach ($validated['bahan'] as $b) {
                RecipeIngredient::create([
                    'recipe_id' => $resep->id,
                    'food_id' => $b['food_id'],
                    'gram_dasar_6_8_bulan' => $b['gram'],
                    'urt' => $b['urt'] ?? '-',
                ]);
            }

            return $resep;
        });

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'buat_resep',
            'objek' => 'RecipeTemplate:'.$resep->id,
            'ringkasan' => "Admin membuat resep baru: {$resep->nama} (belum divalidasi).",
        ]);

        return redirect()->route('admin.resep.index')->with('success', 'Resep baru dibuat (menunggu validasi).');
    }

    public function resepEdit(RecipeTemplate $resep): View
    {
        $resep->load('ingredients');
        $foods = Food::orderBy('nama')->get();

        return view('admin.resep.form', compact('foods', 'resep'));
    }

    public function resepUpdate(Request $request, RecipeTemplate $resep): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'langkah' => ['required', 'string'],
            'usia_min_bulan' => ['required', 'integer', 'min:6', 'max:24'],
            'tekstur' => ['required', 'in:lumat,lembik,keluarga'],
            'bahan' => ['required', 'array', 'min:1'],
            'bahan.*.food_id' => ['required', 'integer', 'exists:foods,id'],
            'bahan.*.gram' => ['required', 'numeric', 'gt:0'],
            'bahan.*.urt' => ['nullable', 'string', 'max:100'],
        ], [
            'bahan.required' => 'Resep wajib memiliki minimal 1 bahan.',
            'bahan.*.food_id.exists' => 'Bahan pangan yang dipilih tidak valid.',
            'bahan.*.gram.gt' => 'Takaran gram bahan harus lebih dari 0.',
        ]);

        DB::transaction(function () use ($resep, $validated): void {
            $resep->update([
                'nama' => $validated['nama'],
                'langkah' => $validated['langkah'],
                'usia_min_bulan' => $validated['usia_min_bulan'],
                'tekstur' => $validated['tekstur'],
                'status_validasi' => false, // Reset validasi saat konten/bahan diubah
            ]);

            $resep->ingredients()->delete();
            foreach ($validated['bahan'] as $b) {
                RecipeIngredient::create([
                    'recipe_id' => $resep->id,
                    'food_id' => $b['food_id'],
                    'gram_dasar_6_8_bulan' => $b['gram'],
                    'urt' => $b['urt'] ?? '-',
                ]);
            }
        });

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'ubah_resep',
            'objek' => 'RecipeTemplate:'.$resep->id,
            'ringkasan' => "Admin mengubah resep: {$resep->nama} (status validasi direset).",
        ]);

        return redirect()->route('admin.resep.index')->with('success', 'Resep diperbarui. Silakan validasi ulang sebelum tampil ke orang tua.');
    }

    public function resepDestroy(RecipeTemplate $resep): RedirectResponse
    {
        if ($resep->foodLogs()->exists()) {
            return back()->withErrors(['resep' => 'Resep tidak dapat dihapus karena sedang dipakai pada riwayat catatan makan anak.']);
        }

        $nama = $resep->nama;
        $id = $resep->id;
        $resep->delete();

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'hapus_resep',
            'objek' => 'RecipeTemplate:'.$id,
            'ringkasan' => "Admin menghapus resep: {$nama}.",
        ]);

        return redirect()->route('admin.resep.index')->with('success', 'Resep berhasil dihapus.');
    }

    public function materiIndex(): View
    {
        $materiList = Materi::orderByDesc('id')->get();

        return view('admin.materi.index', compact('materiList'));
    }

    public function materiCreate(): View
    {
        $materi = null;

        return view('admin.materi.form', compact('materi'));
    }

    public function materiStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:180'],
            'ringkasan' => ['required', 'string', 'max:500'],
            'isi' => ['required', 'string'],
            'kategori' => ['required', 'string', 'max:60'],
            'usia_min_bulan' => ['required', 'integer', 'min:0', 'max:24'],
            'usia_maks_bulan' => ['nullable', 'integer', 'gte:usia_min_bulan', 'max:60'],
            'sumber_nama' => ['required', 'string', 'max:150'],
            'sumber_url' => ['nullable', 'url', 'max:255'],
            'referensi_id' => ['nullable', 'string', 'max:30'],
        ]);

        $slugBase = Str::slug($validated['judul']);
        $slug = $slugBase.'-'.Str::lower(Str::random(5));

        $materi = Materi::create(array_merge($validated, [
            'slug' => $slug,
            'status_validasi' => false,
        ]));

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'buat_materi',
            'objek' => 'Materi:'.$materi->id,
            'ringkasan' => "Admin membuat materi baru: {$materi->judul}.",
        ]);

        return redirect()->route('admin.materi.index')->with('success', 'Materi dibuat (menunggu validasi).');
    }

    public function materiEdit(Materi $materi): View
    {
        return view('admin.materi.form', compact('materi'));
    }

    public function materiUpdate(Request $request, Materi $materi): RedirectResponse
    {
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:180'],
            'ringkasan' => ['required', 'string', 'max:500'],
            'isi' => ['required', 'string'],
            'kategori' => ['required', 'string', 'max:60'],
            'usia_min_bulan' => ['required', 'integer', 'min:0', 'max:24'],
            'usia_maks_bulan' => ['nullable', 'integer', 'gte:usia_min_bulan', 'max:60'],
            'sumber_nama' => ['required', 'string', 'max:150'],
            'sumber_url' => ['nullable', 'url', 'max:255'],
            'referensi_id' => ['nullable', 'string', 'max:30'],
        ]);

        $materi->update($validated);

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'ubah_materi',
            'objek' => 'Materi:'.$materi->id,
            'ringkasan' => "Admin mengubah materi: {$materi->judul}.",
        ]);

        return redirect()->route('admin.materi.index')->with('success', 'Materi diperbarui. Silakan validasi ulang.');
    }

    public function materiDestroy(Materi $materi): RedirectResponse
    {
        $judul = $materi->judul;
        $id = $materi->id;
        $materi->delete();

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'hapus_materi',
            'objek' => 'Materi:'.$id,
            'ringkasan' => "Admin menghapus materi: {$judul}.",
        ]);

        return redirect()->route('admin.materi.index')->with('success', 'Materi berhasil dihapus.');
    }

    public function validasiMateri(Materi $materi): RedirectResponse
    {
        $statusBaru = ! $materi->status_validasi;
        $materi->update([
            'status_validasi' => $statusBaru,
            'divalidasi_oleh' => $statusBaru ? Auth::id() : null,
            'divalidasi_pada' => $statusBaru ? now() : null,
            'dipublikasikan_pada' => $statusBaru ? ($materi->dipublikasikan_pada ?? now()) : null,
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'validasi_materi',
            'objek' => 'Materi:'.$materi->id,
            'ringkasan' => ($statusBaru ? 'Memvalidasi' : 'Membatalkan validasi')." materi: {$materi->judul}.",
        ]);

        return back()->with('success', "Status validasi materi '{$materi->judul}' diperbarui.");
    }
}
