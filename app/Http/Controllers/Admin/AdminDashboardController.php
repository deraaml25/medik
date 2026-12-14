<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Child;
use App\Models\Food;
use App\Models\FoodPrice;
use App\Models\Materi;
use App\Models\PanduanMpasi;
use App\Models\RecipeTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $totalAnak = Child::count();

        // Sebaran status agregat tanpa identitas, dari pengukuran terakhir tiap anak
        // shortcut: memuat semua anak ke memori, ganti ke agregasi SQL bila anak > puluhan ribu
        $levelTerakhir = Child::with('latestMeasurement.nutritionStatus')
            ->get(['id'])
            ->countBy(fn (Child $c) => $c->latestMeasurement?->nutritionStatus?->level);
        $sebaranStatus = [
            'hijau' => $levelTerakhir->get('hijau', 0),
            'kuning' => $levelTerakhir->get('kuning', 0),
            'merah' => $levelTerakhir->get('merah', 0),
        ];

        $resepTervalidasi = RecipeTemplate::where('status_validasi', true)->count();
        $totalResep = RecipeTemplate::count();

        $auditLogs = AuditLog::with('user')->orderBy('waktu', 'desc')->take(10)->get();

        return view('admin.dashboard', compact('totalAnak', 'sebaranStatus', 'resepTervalidasi', 'totalResep', 'auditLogs'));
    }

    public function harga(): View
    {
        $foods = Food::with('latestPrice')->orderBy('nama')->get();

        return view('admin.harga', compact('foods'));
    }

    public function storeHarga(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'kelompok_pangan' => ['required', 'in:pokok,hewani,nabati,sayur,buah,lemak'],
            'kelompok_who' => ['nullable', 'string', 'max:60'],
            'energi' => ['required', 'numeric', 'min:0'],
            'protein' => ['required', 'numeric', 'min:0'],
            'zat_besi' => ['required', 'numeric', 'min:0'],
            'seng' => ['required', 'numeric', 'min:0'],
            'harga_per_100g' => ['required', 'integer', 'min:100'],
            'alergen' => ['nullable', 'string', 'max:60'],
        ]);

        $kode = strtoupper(Str::slug($validated['nama'], '_')).'_'.strtoupper(Str::random(3));

        $food = Food::create([
            'kode' => $kode,
            'nama' => $validated['nama'],
            'kelompok_pangan' => $validated['kelompok_pangan'],
            'kelompok_who' => $validated['kelompok_who'] ?: null,
            'energi' => $validated['energi'],
            'protein' => $validated['protein'],
            'zat_besi' => $validated['zat_besi'],
            'seng' => $validated['seng'],
            'alergen' => $validated['alergen'] ?: null,
        ]);

        FoodPrice::create([
            'food_id' => $food->id,
            'harga_per_100g' => $validated['harga_per_100g'],
            'wilayah' => 'nasional',
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'tambah_bahan_pangan',
            'objek' => 'Food:'.$food->id,
            'ringkasan' => "Admin menambahkan bahan pangan baru: {$food->nama} (Rp {$validated['harga_per_100g']}/100g).",
        ]);

        return back()->with('success', "Bahan pangan \"{$food->nama}\" berhasil ditambahkan.");
    }

    public function updateHarga(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'harga' => ['required', 'array'],
            'harga.*' => ['required', 'numeric', 'min:0'],
        ]);

        foreach ($validated['harga'] as $foodId => $nominal) {
            $food = Food::find($foodId);
            if ($food) {
                FoodPrice::create([
                    'food_id' => $food->id,
                    'wilayah' => 'nasional',
                    'harga_per_100g' => $nominal,
                    'tanggal_pembaruan' => now(),
                    'sumber' => 'Pembaruan Admin',
                ]);
            }
        }

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'Update Harga Pangan',
            'objek' => 'FoodPrice',
            'detail' => 'Admin memperbarui harga sejumlah bahan pangan lokal.',
            'waktu' => now(),
        ]);

        return back()->with('success', 'Harga pangan berhasil diperbarui dan diterapkan ke seluruh rekomendasi menu.');
    }

    public function validasi(): View
    {
        $recipes = RecipeTemplate::with('ingredients.food')->get();
        $panduanList = PanduanMpasi::orderBy('id')->get();
        $materiList = Materi::orderBy('id')->get();

        return view('admin.validasi', compact('recipes', 'panduanList', 'materiList'));
    }

    public function validasiPanduan(PanduanMpasi $panduan): RedirectResponse
    {
        $statusBaru = ! $panduan->status_validasi;
        $panduan->update([
            'status_validasi' => $statusBaru,
            'divalidasi_oleh' => auth()->id(),
            'divalidasi_pada' => now(),
        ]);

        AuditLog::create([
            'user_id' => auth()->id(),
            'aksi' => 'validasi_panduan_mpasi',
            'objek' => 'panduan_mpasi:'.$panduan->id,
            'detail' => ($statusBaru ? 'Memvalidasi' : 'Membatalkan validasi')." panduan: {$panduan->judul} ({$panduan->referensi_id})",
            'waktu' => now(),
        ]);

        return back()->with('success', "Status validasi panduan '{$panduan->judul}' berhasil diperbarui.");
    }

    public function updateValidasi(Request $request): RedirectResponse
    {
        $validatedList = $request->input('validasi', []);

        $recipes = RecipeTemplate::all();
        foreach ($recipes as $r) {
            $isValid = in_array($r->id, $validatedList);
            if ($r->status_validasi !== $isValid) {
                $r->update(['status_validasi' => $isValid]);
            }
        }

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'Validasi Resep MPASI',
            'objek' => 'RecipeTemplate',
            'detail' => 'Admin mengubah status validasi resep MPASI.',
            'waktu' => now(),
        ]);

        return back()->with('success', 'Status validasi resep berhasil disimpan.');
    }
}
