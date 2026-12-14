<?php

namespace App\Services;

use App\Models\Child;

class RingkasanPdfService
{
    /**
     * Hasilkan berkas PDF ringkasan kesehatan anak (profil, pengukuran 30 hari/terakhir, catatan makan 30 hari).
     */
    public function buatPdfAnak(Child $child): string
    {
        $child->load(['measurements.nutritionStatus', 'budget']);
        $logs = $child->foodLogs()
            ->with('recipe')
            ->whereDate('tanggal', '>=', now()->subDays(30)->toDateString())
            ->orderByDesc('tanggal')
            ->limit(30)
            ->get();

        $lines = [
            'RINGKASAN DATA ANAK - SUAP SEHAT',
            'Tanggal Cetak: '.now()->format('d/m/Y H:i'),
            '------------------------------------------------------------',
            'Nama Panggilan : '.$child->nama_panggilan,
            'Tanggal Lahir  : '.$child->tanggal_lahir->format('d/m/Y'),
            'Jenis Kelamin  : '.($child->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan'),
            'Masih ASI      : '.($child->masih_asi ? 'Ya' : 'Tidak'),
            'Alergi         : '.(! empty($child->alergi) ? implode(', ', $child->alergi) : 'Tidak ada'),
            'Anggaran/Hari  : Rp '.number_format((float) ($child->budget->nominal_harian ?? 0), 0, ',', '.'),
            '',
            'RIWAYAT PENGUKURAN & STATUS GIZI:',
        ];

        foreach ($child->measurements as $m) {
            $ns = $m->nutritionStatus;
            $statusTxt = $ns
                ? sprintf('%s (BB/U %.2f, TB/U %.2f, BB/TB %.2f)', strtoupper($ns->level), $ns->z_bbu, $ns->z_tbu, $ns->z_bbtb)
                : 'Belum dianalisis';
            $lines[] = sprintf('- %s | BB: %.1f kg | TB: %.1f cm | %s', $m->tanggal->format('d/m/Y'), $m->bb, $m->tb, $statusTxt);
        }

        $lines[] = '';
        $lines[] = 'CATATAN MAKAN 30 HARI TERAKHIR:';
        if ($logs->isEmpty()) {
            $lines[] = '- Belum ada catatan makan.';
        } else {
            foreach ($logs as $l) {
                $namaMenu = $l->recipe?->nama ?? $l->deskripsi_bebas ?? '-';
                $lines[] = sprintf('- %s (%s) | %s | Porsi: %s | Reaksi: %s', $l->tanggal->format('d/m/Y'), $l->waktu_makan, $namaMenu, $l->porsi_habis, $l->reaksi ?? 'tidak_ada');
            }
        }

        $lines[] = '';
        $lines[] = 'Disclaimer: Dokumen ini pendukung keputusan, bukan diagnosis medis.';

        return $this->renderSimplePdf($lines);
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function renderSimplePdf(array $lines): string
    {
        $content = "BT\n/F1 10 Tf\n40 770 Td\n14 TL\n";
        foreach (array_slice($lines, 0, 50) as $idx => $line) {
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], preg_replace('/[^\x20-\x7E]/', ' ', $line) ?? '');
            $content .= ($idx === 0 ? '' : 'T* ')."({$escaped}) Tj\n";
        }
        $content .= "ET\n";

        $objects = [
            "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
            "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
            "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n",
            "4 0 obj\n<< /Length ".strlen($content)." >>\nstream\n{$content}endstream\nendobj\n",
            "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }
}
