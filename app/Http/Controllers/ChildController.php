<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChildRequest;
use App\Http\Requests\MeasurementRequest;
use App\Models\AuditLog;
use App\Models\Budget;
use App\Models\Child;
use App\Models\Measurement;
use App\Models\NutritionStatus;
use App\Services\NutrisiService;
use App\Services\ReminderService;
use App\Services\ZScoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ChildController extends Controller
{
    public function __construct(
        protected ZScoreService $zScoreService,
        protected NutrisiService $nutrisiService,
        protected ReminderService $reminderService
    ) {}

    public function index(): View
    {
        $user = Auth::user();
        $child = $user->children()->with(['measurements.nutritionStatus', 'budget'])->first();

        return view('anak.index', compact('child'));
    }

    public function storeOrUpdate(ChildRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $validated = $request->validated();

        $child = $user->children()->first();

        if ($child) {
            $dobLama = $child->tanggal_lahir?->format('Y-m-d');
            $jkLama = $child->jenis_kelamin;
            $child->update($validated);
            if ($dobLama !== $child->tanggal_lahir?->format('Y-m-d') || $jkLama !== $child->jenis_kelamin) {
                $this->hitungUlangRiwayat($child);
            }
            $this->reminderService->hasilkanUntukAnak($child->fresh('latestMeasurement'));
            $pesan = 'Profil anak berhasil diperbarui.';
        } else {
            $child = $user->children()->create($validated);
            // Inisialisasi anggaran default
            Budget::create([
                'child_id' => $child->id,
                'nominal_harian' => 25000,
                'wilayah' => 'nasional',
            ]);
            $this->reminderService->hasilkanUntukAnak($child);
            $pesan = 'Profil anak berhasil disimpan.';
        }

        return redirect()->route('anak.index')->with('success', $pesan);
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

        $this->reminderService->hasilkanUntukAnak($child->fresh('latestMeasurement'));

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

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'Hapus Profil Anak',
            'objek' => 'Child',
            'detail' => 'User menghapus profil anak beserta seluruh riwayat pengukuran.',
            'waktu' => now(),
        ]);

        return redirect()->route('dashboard')->with('success', 'Seluruh data anak dan pengukurannya berhasil dihapus.');
    }

    /**
     * Hitung ulang status gizi seluruh riwayat pengukuran saat tanggal lahir atau jenis kelamin anak diperbarui.
     */
    protected function hitungUlangRiwayat(Child $child): void
    {
        $measurements = $child->measurements()->orderBy('tanggal', 'asc')->get();
        $bbSebelumnya = null;
        $tanggalSebelumnya = null;

        foreach ($measurements as $ms) {
            $hasil = $this->nutrisiService->analisisPengukuran(
                $child->tanggal_lahir->format('Y-m-d'),
                $child->jenis_kelamin,
                $ms->tanggal->format('Y-m-d'),
                (float) $ms->bb,
                (float) $ms->tb,
                $bbSebelumnya,
                $ms->cara_ukur,
                $tanggalSebelumnya
            );

            if ($hasil['dapat_dihitung'] ?? false) {
                $ms->nutritionStatus()->updateOrCreate(
                    ['measurement_id' => $ms->id],
                    [
                        'z_bbu' => $hasil['z_bbu'],
                        'z_tbu' => $hasil['z_tbu'],
                        'z_bbtb' => $hasil['z_bbtb'],
                        'kategori' => $hasil['kategori'],
                        'level' => $hasil['level'],
                        'tipe' => $hasil['tipe'] ?? [],
                        'perlu_verifikasi' => (bool) ($hasil['perlu_verifikasi'] ?? false),
                    ]
                );
            }

            $bbSebelumnya = (float) $ms->bb;
            $tanggalSebelumnya = $ms->tanggal->format('Y-m-d');
        }
    }
}
