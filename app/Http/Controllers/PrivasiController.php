<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Child;
use App\Services\RingkasanPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivasiController extends Controller
{
    public function index(): View
    {
        $children = Auth::user()->children()->orderBy('id')->get();

        return view('privasi.index', compact('children'));
    }

    public function eksporCsv(Child $child): StreamedResponse
    {
        Gate::authorize('update', $child);

        $child->load(['measurements.nutritionStatus', 'budget', 'foodLogs.recipe', 'reminders', 'resepFavorit.recipe', 'materiTersimpan.materi']);

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'ekspor_csv_anak',
            'objek' => 'Child:'.$child->id,
            'ringkasan' => 'Pengguna mengekspor data lengkap anak (CSV).',
        ]);

        $filename = 'data-anak-'.$child->id.'-'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($child): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fputcsv($out, ['BAGIAN', 'KOLOM_1', 'KOLOM_2', 'KOLOM_3', 'KOLOM_4', 'KOLOM_5', 'KOLOM_6']);
            fputcsv($out, [
                'children',
                $child->nama_panggilan,
                $child->tanggal_lahir->format('Y-m-d'),
                $child->jenis_kelamin,
                $child->masih_asi ? 'ASI' : 'Non-ASI',
                implode('|', $child->alergi ?? []),
                $child->budget?->nominal_harian ?? 0,
            ]);

            foreach ($child->measurements as $m) {
                $ns = $m->nutritionStatus;
                fputcsv($out, [
                    'measurements',
                    $m->tanggal->format('Y-m-d'),
                    $m->bb,
                    $m->tb,
                    $m->cara_ukur,
                    $ns ? "level={$ns->level};bbu={$ns->z_bbu};tbu={$ns->z_tbu};bbtb={$ns->z_bbtb}" : '',
                    $ns?->kategori ?? '',
                ]);
            }

            foreach ($child->foodLogs as $log) {
                fputcsv($out, [
                    'food_logs',
                    $log->tanggal->format('Y-m-d'),
                    $log->waktu_makan,
                    $log->recipe?->nama ?? $log->deskripsi_bebas ?? '',
                    $log->porsi_habis,
                    $log->reaksi ?? 'tidak_ada',
                    $log->catatan ?? '',
                ]);
            }

            foreach ($child->reminders as $rem) {
                fputcsv($out, [
                    'reminders',
                    $rem->jenis,
                    $rem->jatuh_tempo->format('Y-m-d'),
                    $rem->selesai_pada?->toDateTimeString() ?? '',
                    $rem->catatan ?? '',
                    '',
                    '',
                ]);
            }

            foreach ($child->resepFavorit as $fav) {
                fputcsv($out, [
                    'resep_favorit',
                    $fav->recipe_id,
                    $fav->recipe?->nama ?? '',
                    $fav->created_at?->toDateTimeString() ?? '',
                    '',
                    '',
                    '',
                ]);
            }

            foreach ($child->materiTersimpan as $mt) {
                fputcsv($out, [
                    'materi_tersimpan',
                    $mt->materi_id,
                    $mt->materi?->judul ?? '',
                    $mt->created_at?->toDateTimeString() ?? '',
                    '',
                    '',
                    '',
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function eksporPdf(Child $child, RingkasanPdfService $pdfService): HttpResponse
    {
        Gate::authorize('update', $child);

        AuditLog::create([
            'user_id' => Auth::id(),
            'aksi' => 'ekspor_pdf_anak',
            'objek' => 'Child:'.$child->id,
            'ringkasan' => 'Pengguna mengekspor ringkasan PDF anak.',
        ]);

        $pdf = $pdfService->buatPdfAnak($child);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="ringkasan-anak-'.$child->id.'.pdf"',
        ]);
    }

    public function hapusAkun(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ], [
            'password.required' => 'Konfirmasi password wajib diisi untuk menghapus akun.',
            'password.current_password' => 'Password konfirmasi tidak sesuai.',
        ]);

        $user = Auth::user();
        $userId = $user->id;

        AuditLog::create([
            'user_id' => $userId,
            'aksi' => 'hapus_akun',
            'objek' => 'User:'.$userId,
            'ringkasan' => 'Pengguna menghapus akun beserta seluruh data anak.',
        ]);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $user->delete();

        return redirect('/')->with('success', 'Akun dan seluruh data terkait telah dihapus.');
    }
}
