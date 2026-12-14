<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChildRequest;
use App\Http\Requests\MeasurementRequest;
use App\Models\AuditLog;
use App\Models\Budget;
use App\Models\Child;
use App\Models\Measurement;
use App\Models\NutritionStatus;
use App\Services\AnakAktif;
use App\Services\NutrisiService;
use App\Services\ZScoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ChildController extends Controller
{
    public function __construct(
        protected ZScoreService $zScoreService,
        protected NutrisiService $nutrisiService,
        protected AnakAktif $anakAktif
    ) {}

    public function index(Request $request): View
    {
        $user = Auth::user();
        $child = $request->boolean('baru')
            ? null
            : $this->anakAktif->untuk($user, ['measurements.nutritionStatus', 'budget']);

        return view('anak.index', compact('child'));
    }

    public function storeOrUpdate(ChildRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $validated = $request->validated();

        $alergiUtama = array_map(fn ($v) => mb_strtolower(trim((string) $v)), $validated['alergi'] ?? []);
        $alergiLainnya = array_filter(array_map(
            fn ($v) => mb_strtolower(trim($v)),
            explode(',', (string) $request->input('alergi_lainnya', ''))
        ));
        $validated['alergi'] = array_values(array_unique(array_merge($alergiUtama, $alergiLainnya)));

        $child = null;
        if ($request->filled('child_id')) {
            $child = Child::findOrFail((int) $request->input('child_id'));
            Gate::authorize('update', $child);
        } elseif (! $request->boolean('tambah_baru')) {
            $child = $this->anakAktif->untuk($user);
        }

        if ($child) {
            $child->update($validated);
            $pesan = 'Profil anak berhasil diperbarui.';
        } else {
            $maksAnak = (int) config('gizi.heuristik.maks_anak_per_akun', 5);
            if ($user->children()->count() >= $maksAnak) {
                return back()->withErrors(['nama_panggilan' => "Maksimal {$maksAnak} profil anak per akun."])->withInput();
            }

            $child = $user->children()->create($validated);
            Budget::create([
                'child_id' => $child->id,
                'nominal_harian' => 25000,
                'wilayah' => 'nasional',
            ]);
            $this->anakAktif->pilih($user, $child->id);
            $pesan = 'Profil anak berhasil disimpan.';
        }

        return redirect()->route('anak.index')->with('success', $pesan);
    }

    public function pilihAktif(Request $request): RedirectResponse
    {
        $request->validate([
            'child_id' => ['required', 'integer', 'exists:children,id'],
        ]);

        $child = Child::findOrFail((int) $request->input('child_id'));
        Gate::authorize('update', $child);
        $this->anakAktif->pilih(Auth::user(), $child->id);

        return back()->with('success', "Beralih ke profil {$child->nama_panggilan}.");
    }

    public function storeMeasurement(MeasurementRequest $request): RedirectResponse
    {
        $child = Child::findOrFail($request->child_id);
        Gate::authorize('update', $child);

        $validated = $request->validated();

        // Validasi logika tanggal ukur dan batas usia
        try {
            $usiaBulan = $this->zScoreService->hitungUsiaBulan($child->tanggal_lahir->format('Y-m-d'), $validated['tanggal']);
        } catch (\Exception $e) {
            return back()->withErrors(['tanggal' => $e->getMessage()])->withInput();
        }

        if ($usiaBulan > 24.5) {
            return back()->withErrors(['tanggal' => 'Aplikasi ini dirancang khusus untuk memantau anak usia 0-24 bulan.'])->withInput();
        }

        // Ambil data pengukuran terakhir sebelum tanggal ini untuk cek kenaikan berat badan
        $pengukuranSebelumnya = $child->measurements()
            ->where('tanggal', '<', $validated['tanggal'])
            ->orderBy('tanggal', 'desc')
            ->first();

        $bbSebelumnya = $pengukuranSebelumnya ? (float) $pengukuranSebelumnya->bb : null;
        $tanggalSebelumnya = $pengukuranSebelumnya ? $pengukuranSebelumnya->tanggal->format('Y-m-d') : null;
        $caraUkur = $validated['cara_ukur'] ?? ($usiaBulan < 24.0 ? 'berbaring' : 'berdiri');

        // Analisis status gizi dengan Z-Score WHO & Permenkes No. 2/2020
        $hasil = $this->nutrisiService->analisisPengukuran(
            $child->tanggal_lahir->format('Y-m-d'),
            $child->jenis_kelamin,
            $validated['tanggal'],
            (float) $validated['bb'],
            (float) $validated['tb'],
            $bbSebelumnya,
            $caraUkur,
            $tanggalSebelumnya
        );

        if (! ($hasil['dapat_dihitung'] ?? false)) {
            return back()->withErrors([
                'tb' => $hasil['alasan'] ?? 'Status gizi tidak dapat dihitung karena data referensi WHO tidak tersedia.',
            ])->withInput();
        }

        if (($hasil['perlu_verifikasi'] ?? false) && ! $request->boolean('konfirmasi_data')) {
            return back()
                ->withErrors(['perlu_verifikasi' => 'Nilai tampak tidak wajar, periksa kembali BB dan TB'])
                ->with('perlu_verifikasi', true)
                ->withInput();
        }

        $measurement = Measurement::create([
            'child_id' => $child->id,
            'tanggal' => $validated['tanggal'],
            'bb' => $validated['bb'],
            'tb' => $validated['tb'],
            'cara_ukur' => $caraUkur,
        ]);

        NutritionStatus::create([
            'measurement_id' => $measurement->id,
            'z_bbu' => $hasil['z_bbu'],
            'z_tbu' => $hasil['z_tbu'],
            'z_bbtb' => $hasil['z_bbtb'],
            'kategori' => $hasil['kategori'],
            'level' => $hasil['level'],
            'tipe' => $hasil['tipe'] ?? [],
            'perlu_verifikasi' => (bool) ($hasil['perlu_verifikasi'] ?? false),
        ]);

        return redirect()->route('dashboard')->with('success', 'Pengukuran berhasil disimpan dan status gizi telah dihitung.');
    }

    public function destroyMeasurement(Measurement $measurement): RedirectResponse
    {
        $child = $measurement->child;
        Gate::authorize('update', $child);

        $measurement->delete();

        return back()->with('success', 'Data pengukuran berhasil dihapus.');
    }

    public function destroyChild(Child $child): RedirectResponse
    {
        Gate::authorize('delete', $child);

        $child->delete();
        $this->anakAktif->hapusSesi();

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'Hapus Profil Anak',
            'objek' => 'Child',
            'detail' => 'User menghapus profil anak beserta seluruh riwayat pengukuran.',
            'waktu' => now(),
        ]);

        return redirect()->route('dashboard')->with('success', 'Seluruh data anak dan pengukurannya berhasil dihapus.');
    }
}
