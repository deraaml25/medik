<?php

namespace Database\Seeders;

use App\Models\Materi;
use Illuminate\Database\Seeder;

class MateriSeeder extends Seeder
{
    public function run(): void
    {
        // Seluruh contoh materi berasal dari konten yang sudah ada di repo (PanduanMpasiSeeder & config/gizi.php),
        // dengan status_validasi = false sampai divalidasi oleh admin.
        $items = [
            [
                'judul' => 'ASI Eksklusif dan Lanjutan Hingga 2 Tahun',
                'slug' => 'asi-eksklusif-dan-lanjutan-2-tahun',
                'ringkasan' => 'Ringkasan pemberian ASI di bawah 6 bulan dan lanjutan bersama MP-ASI hingga 2 tahun atau lebih.',
                'isi' => "## Mengapa ASI Eksklusif Penting?\n\nPada usia **0–6 bulan**, bayi tidak memerlukan makanan atau minuman lain selain ASI (R8). ASI mengandung seluruh zat gizi dan cairan yang dibutuhkan bayi pada 6 bulan pertama kehidupannya.\n\n## Melanjutkan ASI Setelah 6 Bulan\n\nSetelah usia 6 bulan, ASI saja tidak lagi mencukupi kebutuhan energi dan zat besi bayi, sehingga perlu didampingi **MP-ASI yang adekuat**. Namun, tetap lanjutkan pemberian ASI sesuai permintaan anak hingga usia **2 tahun atau lebih** (R3).\n\n## Sumber & Video Edukasi\n- Portal Resmi Kemenkes: [Ayo Sehat Kemkes](https://ayosehat.kemkes.go.id)\n- Video Edukasi YouTube: [Cari Edukasi ASI & MP-ASI Kemenkes RI](https://www.youtube.com/results?search_query=Kemenkes+RI+ASI+Eksklusif+MPASI)",
                'kategori' => 'ASI',
                'usia_min_bulan' => 0,
                'usia_maks_bulan' => 24,
                'sumber_nama' => 'WHO 2023, Kemenkes & IDAI',
                'sumber_url' => 'https://ayosehat.kemkes.go.id',
                'referensi_id' => 'R3, R8',
                'status_validasi' => false,
            ],
            [
                'judul' => 'MP-ASI Tanpa Gula dan Garam Tambahan',
                'slug' => 'mpasi-tanpa-gula-dan-garam-tambahan',
                'ringkasan' => 'Panduan penyiapan MP-ASI tanpa gula, garam, penyedap, dan pewarna tambahan.',
                'isi' => "## 4 Syarat MP-ASI (Kemenkes)\n- **Tepat waktu**: mulai usia 6 bulan.\n- **Adekuat**: mengandung karbohidrat, **protein hewani** (telur, ikan, daging, hati ayam), lemak tambahan, serta sayur/buah.\n- **Aman**: diolah dan disimpan secara higienis.\n- **Cara pemberian benar (Responsive Feeding)**: kenali tanda lapar dan kenyang anak, batasi waktu makan maksimal 30 menit, dan jangan memaksa.\n\n## Batas Gula, Garam, dan Penyedap\nSiapkan MP-ASI tanpa tambahan gula, garam, penyedap, atau pewarna. Untuk usia **6–23 bulan**, batas garam tambahan **kurang dari 1 gram per hari** (R5).\n\n## Sumber & Video Edukasi\n- Portal Resmi Kemenkes: [Ayo Sehat Kemkes](https://ayosehat.kemkes.go.id)\n- Video Edukasi YouTube: [Cari Webinar MP-ASI Kemenkes & IDAI](https://www.youtube.com/results?search_query=Webinar+MPASI+IDAI+Kemenkes)",
                'kategori' => 'MPASI',
                'usia_min_bulan' => 6,
                'usia_maks_bulan' => 23,
                'sumber_nama' => 'Kemenkes RI (Ayo Sehat)',
                'sumber_url' => 'https://ayosehat.kemkes.go.id',
                'referensi_id' => 'R5',
                'status_validasi' => false,
            ],
            [
                'judul' => 'Keamanan Pangan dan Pencegahan Tersedak',
                'slug' => 'keamanan-pangan-dan-pencegahan-tersedak',
                'ringkasan' => 'Telur matang sempurna, aturan kacang utuh, serta menghindari madu di bawah 12 bulan.',
                'isi' => "## Aturan Keamanan Bahan Makanan\n- **Telur matang sempurna**: Pastikan telur dimasak hingga matang sempurna; telur mentah atau setengah matang tidak dianjurkan untuk bayi dan balita (R8).\n- **Kacang-kacangan**: Jangan berikan kacang utuh untuk anak di bawah 5 tahun karena berisiko tersedak; haluskan atau campurkan ke dalam makanan (R10).\n- **Madu**: Jangan berikan madu untuk anak di bawah usia **12 bulan** (R10).\n- **Tekstur aman**: Hindari makanan keras, bulat, atau lengket.\n\n## Pengenalan Alergen\nPengenalan alergen umum (seperti telur atau kacang) tidak perlu ditunda dan dapat dimulai sekitar usia 6 bulan satu per satu dalam jumlah kecil sambil mengamati reaksi anak (R10).\n\n## Sumber & Video Edukasi\n- Website Resmi IDAI: [www.idai.or.id](https://www.idai.or.id)\n- Video Edukasi YouTube: [Cari Panduan Tekstur & Keamanan MP-ASI IDAI](https://www.youtube.com/results?search_query=Tahapan+Tekstur+MPASI+IDAI)",
                'kategori' => 'Keamanan Makan',
                'usia_min_bulan' => 6,
                'usia_maks_bulan' => 23,
                'sumber_nama' => 'IDAI & Referensi Keselamatan',
                'sumber_url' => 'https://www.idai.or.id',
                'referensi_id' => 'R8, R10',
                'status_validasi' => false,
            ],
        ];

        foreach ($items as $item) {
            Materi::updateOrCreate(['slug' => $item['slug']], $item);
        }
    }
}
