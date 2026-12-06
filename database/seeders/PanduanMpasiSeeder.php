<?php

namespace Database\Seeders;

use App\Models\PanduanMpasi;
use Illuminate\Database\Seeder;

class PanduanMpasiSeeder extends Seeder
{
    public function run(): void
    {
        $kartu = [
            [
                'kategori' => 'keamanan_bumbu',
                'usia_min_bulan' => 6,
                'usia_maks_bulan' => 23,
                'judul' => 'Tanpa Gula dan Garam Tambahan',
                'isi' => 'Siapkan MPASI tanpa tambahan gula, garam, penyedap, atau pewarna. Untuk usia 6–23 bulan, batas garam tambahan kurang dari 1 gram per hari.',
                'referensi_id' => 'R5',
                'perlu_verifikasi' => false,
                'status_validasi' => true,
            ],
            [
                'kategori' => 'keragaman',
                'usia_min_bulan' => 6,
                'usia_maks_bulan' => 23,
                'judul' => 'Pangan Hewani dan 5 dari 8 Kelompok',
                'isi' => 'Sertakan pangan hewani seperti telur, ikan, atau daging setiap hari, serta usahakan minimal 5 dari 8 kelompok pangan dalam sehari.',
                'referensi_id' => 'R3, R4',
                'perlu_verifikasi' => false,
                'status_validasi' => true,
            ],
            [
                'kategori' => 'keamanan_pangan',
                'usia_min_bulan' => 6,
                'usia_maks_bulan' => 23,
                'judul' => 'Masak Telur Hingga Matang Sempurna',
                'isi' => 'Pastikan telur dimasak hingga matang sempurna sebelum disajikan. Telur mentah atau setengah matang tidak dianjurkan.',
                'referensi_id' => 'R8',
                'perlu_verifikasi' => true, // sumber sekunder
                'status_validasi' => true,
            ],
            [
                'kategori' => 'alergen',
                'usia_min_bulan' => 6,
                'usia_maks_bulan' => 23,
                'judul' => 'Kenalkan Alergen Satu per Satu',
                'isi' => 'Pengenalan bahan seperti telur atau kacang tidak perlu ditunda mulai sekitar 6 bulan. Berikan satu per satu dalam jumlah kecil sambil mengamati ruam, muntah, bengkak, atau sesak.',
                'referensi_id' => 'R10',
                'perlu_verifikasi' => true, // sumber sekunder
                'status_validasi' => true,
            ],
            [
                'kategori' => 'keselamatan',
                'usia_min_bulan' => 6,
                'usia_maks_bulan' => 23,
                'judul' => 'Cegah Tersedak dan Hindari Madu di Bawah 12 Bulan',
                'isi' => 'Jangan berikan kacang utuh untuk anak di bawah 5 tahun (haluskan atau campur ke makanan), hindari makanan keras/bulat/lengket, dan jangan berikan madu untuk anak di bawah 12 bulan.',
                'referensi_id' => 'R10',
                'perlu_verifikasi' => true, // sumber sekunder
                'status_validasi' => true,
            ],
            [
                'kategori' => 'pemberian_makan',
                'usia_min_bulan' => 6,
                'usia_maks_bulan' => 23,
                'judul' => 'Tanggap Tanda Lapar dan Kenyang',
                'isi' => 'Berikan makan secara responsif dengan mengamati tanda lapar dan kenyang anak, tanpa memaksa anak menghabiskan porsi.',
                'referensi_id' => 'R3, R4',
                'perlu_verifikasi' => false,
                'status_validasi' => true,
            ],
            [
                'kategori' => 'asi',
                'usia_min_bulan' => 0,
                'usia_maks_bulan' => 24,
                'judul' => 'Lanjutkan ASI Hingga 2 Tahun atau Lebih',
                'isi' => 'Teruskan pemberian ASI sesuai permintaan anak hingga usia 2 tahun atau lebih bersamaan dengan MPASI bergizi.',
                'referensi_id' => 'R3',
                'perlu_verifikasi' => false,
                'status_validasi' => true,
            ],
            [
                'kategori' => 'porsi_tekstur',
                'usia_min_bulan' => 6,
                'usia_maks_bulan' => 23,
                'judul' => 'Sesuaikan Frekuensi, Porsi, dan Tekstur',
                'isi' => 'Tingkatkan frekuensi makan, jumlah porsi, dan kepadatan tekstur secara bertahap sesuai kelompok usia 6–8, 9–11, dan 12–23 bulan.',
                'referensi_id' => 'R9',
                'perlu_verifikasi' => true, // sumber sekunder
                'status_validasi' => true,
            ],
        ];

        foreach ($kartu as $item) {
            PanduanMpasi::updateOrCreate(['judul' => $item['judul']], $item);
        }
    }
}
