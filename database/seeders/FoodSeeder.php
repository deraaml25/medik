<?php

namespace Database\Seeders;

use App\Models\Food;
use App\Models\FoodPrice;
use Illuminate\Database\Seeder;

class FoodSeeder extends Seeder
{
    /**
     * Seeder pangan lokal dengan harga per 100g dan nilai gizi TKPI (Tabel Komposisi Pangan Indonesia).
     */
    public function run(): void
    {
        $foods = [
            [
                'kode' => 'beras',
                'nama' => 'Beras',
                'kelompok_pangan' => 'Makanan Pokok',
                'hewani' => false,
                'alergen' => null,
                'energi' => 360.0,
                'protein' => 6.8,
                'zat_besi' => 0.8,
                'seng' => 1.4,
                'harga' => 1400,
            ],
            [
                'kode' => 'lele',
                'nama' => 'Ikan lele',
                'kelompok_pangan' => 'Lauk Hewani',
                'hewani' => true,
                'alergen' => 'ikan',
                'energi' => 105.0,
                'protein' => 18.7,
                'zat_besi' => 1.2,
                'seng' => 1.1,
                'harga' => 3200,
            ],
            [
                'kode' => 'hati',
                'nama' => 'Hati ayam',
                'kelompok_pangan' => 'Lauk Hewani',
                'hewani' => true,
                'alergen' => null,
                'energi' => 167.0,
                'protein' => 24.3,
                'zat_besi' => 15.8,
                'seng' => 3.2,
                'harga' => 2000,
            ],
            [
                'kode' => 'ayam',
                'nama' => 'Daging ayam',
                'kelompok_pangan' => 'Lauk Hewani',
                'hewani' => true,
                'alergen' => null,
                'energi' => 298.0,
                'protein' => 18.2,
                'zat_besi' => 1.5,
                'seng' => 1.3,
                'harga' => 3000,
            ],
            [
                'kode' => 'telur',
                'nama' => 'Telur ayam',
                'kelompok_pangan' => 'Lauk Hewani',
                'hewani' => true,
                'alergen' => 'telur',
                'energi' => 155.0,
                'protein' => 12.6,
                'zat_besi' => 2.7,
                'seng' => 1.1,
                'harga' => 2800,
            ],
            [
                'kode' => 'tahu',
                'nama' => 'Tahu',
                'kelompok_pangan' => 'Lauk Nabati',
                'hewani' => false,
                'alergen' => 'kedelai',
                'energi' => 80.0,
                'protein' => 10.9,
                'zat_besi' => 0.8,
                'seng' => 0.8,
                'harga' => 1000,
            ],
            [
                'kode' => 'tempe',
                'nama' => 'Tempe',
                'kelompok_pangan' => 'Lauk Nabati',
                'hewani' => false,
                'alergen' => 'kedelai',
                'energi' => 201.0,
                'protein' => 20.8,
                'zat_besi' => 4.0,
                'seng' => 1.7,
                'harga' => 1200,
            ],
            [
                'kode' => 'wortel',
                'nama' => 'Wortel',
                'kelompok_pangan' => 'Sayuran',
                'hewani' => false,
                'alergen' => null,
                'energi' => 36.0,
                'protein' => 1.0,
                'zat_besi' => 0.8,
                'seng' => 0.3,
                'harga' => 1200,
            ],
            [
                'kode' => 'bayam',
                'nama' => 'Bayam',
                'kelompok_pangan' => 'Sayuran',
                'hewani' => false,
                'alergen' => null,
                'energi' => 16.0,
                'protein' => 0.9,
                'zat_besi' => 3.5,
                'seng' => 0.4,
                'harga' => 1000,
            ],
            [
                'kode' => 'labu',
                'nama' => 'Labu kuning',
                'kelompok_pangan' => 'Sayuran',
                'hewani' => false,
                'alergen' => null,
                'energi' => 29.0,
                'protein' => 1.1,
                'zat_besi' => 1.4,
                'seng' => 0.2,
                'harga' => 800,
            ],
            [
                'kode' => 'kentang',
                'nama' => 'Kentang',
                'kelompok_pangan' => 'Makanan Pokok',
                'hewani' => false,
                'alergen' => null,
                'energi' => 62.0,
                'protein' => 2.1,
                'zat_besi' => 0.7,
                'seng' => 0.3,
                'harga' => 1500,
            ],
            [
                'kode' => 'ubi',
                'nama' => 'Ubi',
                'kelompok_pangan' => 'Makanan Pokok',
                'hewani' => false,
                'alergen' => null,
                'energi' => 119.0,
                'protein' => 1.8,
                'zat_besi' => 0.7,
                'seng' => 0.3,
                'harga' => 1000,
            ],
            [
                'kode' => 'pisang',
                'nama' => 'Pisang',
                'kelompok_pangan' => 'Buah',
                'hewani' => false,
                'alergen' => null,
                'energi' => 92.0,
                'protein' => 1.0,
                'zat_besi' => 0.5,
                'seng' => 0.2,
                'harga' => 1500,
            ],
            [
                'kode' => 'alpukat',
                'nama' => 'Alpukat',
                'kelompok_pangan' => 'Buah',
                'hewani' => false,
                'alergen' => null,
                'energi' => 85.0,
                'protein' => 0.9,
                'zat_besi' => 0.9,
                'seng' => 0.4,
                'harga' => 3000,
            ],
            [
                'kode' => 'minyak',
                'nama' => 'Minyak/santan',
                'kelompok_pangan' => 'Lemak Tambahan',
                'hewani' => false,
                'alergen' => null,
                'energi' => 884.0,
                'protein' => 0.0,
                'zat_besi' => 0.1,
                'seng' => 0.0,
                'harga' => 2000,
            ],
            // Tambahan pangan lokal dari Buku Resep Makanan Lokal Balita dan Ibu Hamil (Kemenkes RI)
            [
                'kode' => 'singkong',
                'nama' => 'Singkong putih',
                'kelompok_pangan' => 'Makanan Pokok',
                'hewani' => false,
                'alergen' => null,
                'energi' => 154.0,
                'protein' => 1.0,
                'zat_besi' => 1.1,
                'seng' => 0.3,
                'harga' => 600,
            ],
            [
                'kode' => 'kembung',
                'nama' => 'Ikan kembung',
                'kelompok_pangan' => 'Lauk Hewani',
                'hewani' => true,
                'alergen' => 'ikan',
                'energi' => 167.0,
                'protein' => 21.3,
                'zat_besi' => 0.9,
                'seng' => 1.1,
                'harga' => 4000,
            ],
            [
                'kode' => 'mujair',
                'nama' => 'Ikan mujair',
                'kelompok_pangan' => 'Lauk Hewani',
                'hewani' => true,
                'alergen' => 'ikan',
                'energi' => 89.0,
                'protein' => 18.7,
                'zat_besi' => 1.5,
                'seng' => 0.9,
                'harga' => 3500,
            ],
            [
                'kode' => 'telur_puyuh',
                'nama' => 'Telur puyuh',
                'kelompok_pangan' => 'Lauk Hewani',
                'hewani' => true,
                'alergen' => 'telur',
                'energi' => 116.0,
                'protein' => 10.7,
                'zat_besi' => 3.5,
                'seng' => 1.5,
                'harga' => 3500,
            ],
            [
                'kode' => 'jagung',
                'nama' => 'Jagung pipil',
                'kelompok_pangan' => 'Makanan Pokok',
                'hewani' => false,
                'alergen' => null,
                'energi' => 140.0,
                'protein' => 4.7,
                'zat_besi' => 1.1,
                'seng' => 0.6,
                'harga' => 1000,
            ],
            [
                'kode' => 'tepung_jagung',
                'nama' => 'Tepung jagung',
                'kelompok_pangan' => 'Makanan Pokok',
                'hewani' => false,
                'alergen' => null,
                'energi' => 355.0,
                'protein' => 9.2,
                'zat_besi' => 2.4,
                'seng' => 0.8,
                'harga' => 1800,
            ],
            [
                'kode' => 'kangkung',
                'nama' => 'Daun kangkung',
                'kelompok_pangan' => 'Sayuran',
                'hewani' => false,
                'alergen' => null,
                'energi' => 28.0,
                'protein' => 3.4,
                'zat_besi' => 2.3,
                'seng' => 0.4,
                'harga' => 1000,
            ],
            [
                'kode' => 'sawi',
                'nama' => 'Sawi hijau',
                'kelompok_pangan' => 'Sayuran',
                'hewani' => false,
                'alergen' => null,
                'energi' => 28.0,
                'protein' => 2.3,
                'zat_besi' => 2.9,
                'seng' => 0.3,
                'harga' => 1000,
            ],
            [
                'kode' => 'tomat',
                'nama' => 'Tomat',
                'kelompok_pangan' => 'Sayuran',
                'hewani' => false,
                'alergen' => null,
                'energi' => 24.0,
                'protein' => 1.3,
                'zat_besi' => 0.6,
                'seng' => 0.2,
                'harga' => 1200,
            ],
            [
                'kode' => 'jeruk',
                'nama' => 'Jeruk manis',
                'kelompok_pangan' => 'Buah',
                'hewani' => false,
                'alergen' => null,
                'energi' => 45.0,
                'protein' => 0.9,
                'zat_besi' => 0.4,
                'seng' => 0.1,
                'harga' => 2000,
            ],
            [
                'kode' => 'pepaya',
                'nama' => 'Pepaya',
                'kelompok_pangan' => 'Buah',
                'hewani' => false,
                'alergen' => null,
                'energi' => 46.0,
                'protein' => 0.5,
                'zat_besi' => 1.7,
                'seng' => 0.1,
                'harga' => 1000,
            ],
            [
                'kode' => 'kacang_merah',
                'nama' => 'Kacang merah',
                'kelompok_pangan' => 'Lauk Nabati',
                'hewani' => false,
                'alergen' => 'kacang',
                'energi' => 314.0,
                'protein' => 22.1,
                'zat_besi' => 10.3,
                'seng' => 2.9,
                'harga' => 2500,
            ],
            [
                'kode' => 'soun',
                'nama' => 'Soun',
                'kelompok_pangan' => 'Makanan Pokok',
                'hewani' => false,
                'alergen' => null,
                'energi' => 363.0,
                'protein' => 4.7,
                'zat_besi' => 1.8,
                'seng' => 0.3,
                'harga' => 2000,
            ],
            // Tambahan pangan menengah–premium (TKPI & Bapanas)
            [
                'kode' => 'daging_sapi',
                'nama' => 'Daging sapi giling',
                'kelompok_pangan' => 'Lauk Hewani',
                'hewani' => true,
                'alergen' => null,
                'energi' => 201.0,
                'protein' => 18.8,
                'zat_besi' => 2.8,
                'seng' => 4.2,
                'harga' => 13500,
            ],
            [
                'kode' => 'hati_sapi',
                'nama' => 'Hati sapi',
                'kelompok_pangan' => 'Lauk Hewani',
                'hewani' => true,
                'alergen' => null,
                'energi' => 116.0,
                'protein' => 19.7,
                'zat_besi' => 6.5,
                'seng' => 4.0,
                'harga' => 6500,
            ],
            [
                'kode' => 'udang',
                'nama' => 'Udang segar',
                'kelompok_pangan' => 'Lauk Hewani',
                'hewani' => true,
                'alergen' => 'udang',
                'energi' => 91.0,
                'protein' => 21.0,
                'zat_besi' => 8.0,
                'seng' => 1.6,
                'harga' => 9000,
            ],
            [
                'kode' => 'tenggiri',
                'nama' => 'Ikan tenggiri',
                'kelompok_pangan' => 'Lauk Hewani',
                'hewani' => true,
                'alergen' => 'ikan',
                'energi' => 112.0,
                'protein' => 21.4,
                'zat_besi' => 0.9,
                'seng' => 1.1,
                'harga' => 11000,
            ],
            [
                'kode' => 'brokoli',
                'nama' => 'Brokoli',
                'kelompok_pangan' => 'Sayuran',
                'hewani' => false,
                'alergen' => null,
                'energi' => 23.0,
                'protein' => 3.3,
                'zat_besi' => 1.0,
                'seng' => 0.4,
                'harga' => 3500,
            ],
            [
                'kode' => 'mentega',
                'nama' => 'Mentega',
                'kelompok_pangan' => 'Lemak Tambahan',
                'hewani' => false,
                'alergen' => 'susu',
                'energi' => 705.0,
                'protein' => 0.5,
                'zat_besi' => 0.0,
                'seng' => 0.1,
                'harga' => 6500,
            ],
            [
                'kode' => 'susu_uht',
                'nama' => 'Susu sapi cair',
                'kelompok_pangan' => 'Susu & Olahan',
                'hewani' => false,
                'alergen' => 'susu',
                'energi' => 61.0,
                'protein' => 3.2,
                'zat_besi' => 0.1,
                'seng' => 0.4,
                'harga' => 2200,
            ],
            [
                'kode' => 'keju',
                'nama' => 'Keju cheddar',
                'kelompok_pangan' => 'Susu & Olahan',
                'hewani' => false,
                'alergen' => 'susu',
                'energi' => 326.0,
                'protein' => 22.8,
                'zat_besi' => 1.5,
                'seng' => 3.1,
                'harga' => 12000,
            ],
            [
                'kode' => 'beras_merah',
                'nama' => 'Beras merah',
                'kelompok_pangan' => 'Makanan Pokok',
                'hewani' => false,
                'alergen' => null,
                'energi' => 352.0,
                'protein' => 7.3,
                'zat_besi' => 1.8,
                'seng' => 1.6,
                'harga' => 2200,
            ],
        ];

        // R2: Pemetaan 8 kelompok pangan WHO/UNICEF 2021.
        // Bahan yang meragukan (tahu/tempe, buah/sayur kaya vitamin A vs lainnya) ditandai // TODO-AHLI-GIZI.
        $kelompokWhoMap = [
            'Beras' => 'pokok_umbi', // R2
            'Kentang' => 'pokok_umbi', // R2
            'Ubi' => 'pokok_umbi', // R2
            'Singkong putih' => 'pokok_umbi', // R2
            'Jagung pipil' => 'pokok_umbi', // R2
            'Tepung jagung' => 'pokok_umbi', // R2
            'Soun' => 'pokok_umbi', // R2
            'Beras merah' => 'pokok_umbi', // R2
            'Ikan lele' => 'daging_ikan', // R2
            'Hati ayam' => 'daging_ikan', // R2
            'Daging ayam' => 'daging_ikan', // R2
            'Ikan kembung' => 'daging_ikan', // R2
            'Ikan mujair' => 'daging_ikan', // R2
            'Daging sapi giling' => 'daging_ikan', // R2
            'Hati sapi' => 'daging_ikan', // R2
            'Udang segar' => 'daging_ikan', // R2
            'Ikan tenggiri' => 'daging_ikan', // R2
            'Telur ayam' => 'telur', // R2
            'Telur puyuh' => 'telur', // R2
            'Susu sapi cair' => 'susu_olahan', // R2
            'Keju cheddar' => 'susu_olahan', // R2
            'Kacang merah' => 'kacang_biji', // R2
            'Tahu' => 'kacang_biji', // R2 // TODO-AHLI-GIZI
            'Tempe' => 'kacang_biji', // R2 // TODO-AHLI-GIZI
            'Wortel' => 'buah_sayur_vit_a', // R2 // TODO-AHLI-GIZI
            'Bayam' => 'buah_sayur_vit_a', // R2 // TODO-AHLI-GIZI
            'Labu kuning' => 'buah_sayur_vit_a', // R2 // TODO-AHLI-GIZI
            'Pepaya' => 'buah_sayur_vit_a', // R2 // TODO-AHLI-GIZI
            'Daun kangkung' => 'buah_sayur_vit_a', // R2 // TODO-AHLI-GIZI
            'Sawi hijau' => 'buah_sayur_vit_a', // R2 // TODO-AHLI-GIZI
            'Brokoli' => 'buah_sayur_vit_a', // R2 // TODO-AHLI-GIZI
            'Pisang' => 'buah_sayur_lain', // R2 // TODO-AHLI-GIZI
            'Alpukat' => 'buah_sayur_lain', // R2 // TODO-AHLI-GIZI
            'Tomat' => 'buah_sayur_lain', // R2 // TODO-AHLI-GIZI
            'Jeruk manis' => 'buah_sayur_lain', // R2 // TODO-AHLI-GIZI
        ];

        // R2: Lemak/minyak bukan termasuk 8 kelompok pangan
        $bukanKelompokList = [
            'Minyak/santan', // R2
            'Mentega', // R2
        ];

        // Vitamin A, mcg RE per 100 g bagian dapat dimakan (RE = retinol + beta-karoten/6).
        // TODO-AHLI-GIZI: SEMUA nilai di bawah adalah perkiraan, belum dicocokkan baris per baris
        // dengan TKPI 2017 (mentah vs matang, varietas). Wajib verifikasi sebelum dipakai klinis.
        $vitaminAMap = [
            'Beras' => 0, // TODO-AHLI-GIZI
            'Ikan lele' => 30, // TODO-AHLI-GIZI
            'Hati ayam' => 3000, // TODO-AHLI-GIZI: sumber retinol sangat tinggi
            'Daging ayam' => 50, // TODO-AHLI-GIZI
            'Telur ayam' => 140, // TODO-AHLI-GIZI
            'Tahu' => 0, // TODO-AHLI-GIZI
            'Tempe' => 0, // TODO-AHLI-GIZI
            'Wortel' => 630, // TODO-AHLI-GIZI
            'Bayam' => 450, // TODO-AHLI-GIZI
            'Labu kuning' => 260, // TODO-AHLI-GIZI
            'Kentang' => 0, // TODO-AHLI-GIZI
            'Ubi' => 5, // TODO-AHLI-GIZI: nilai ubi jalar putih; ubi jalar oranye/merah jauh lebih tinggi
            'Pisang' => 8, // TODO-AHLI-GIZI
            'Alpukat' => 30, // TODO-AHLI-GIZI
            'Minyak/santan' => 0, // TODO-AHLI-GIZI
            'Singkong putih' => 0, // TODO-AHLI-GIZI
            'Ikan kembung' => 30, // TODO-AHLI-GIZI
            'Ikan mujair' => 30, // TODO-AHLI-GIZI
            'Telur puyuh' => 150, // TODO-AHLI-GIZI
            'Jagung pipil' => 60, // TODO-AHLI-GIZI: jagung kuning
            'Tepung jagung' => 0, // TODO-AHLI-GIZI
            'Daun kangkung' => 400, // TODO-AHLI-GIZI
            'Sawi hijau' => 250, // TODO-AHLI-GIZI
            'Tomat' => 50, // TODO-AHLI-GIZI
            'Jeruk manis' => 20, // TODO-AHLI-GIZI
            'Pepaya' => 135, // TODO-AHLI-GIZI
            'Kacang merah' => 0, // TODO-AHLI-GIZI
            'Soun' => 0, // TODO-AHLI-GIZI
            'Daging sapi giling' => 10, // TODO-AHLI-GIZI
            'Hati sapi' => 5000, // TODO-AHLI-GIZI: sumber retinol sangat tinggi
            'Udang segar' => 50, // TODO-AHLI-GIZI
            'Ikan tenggiri' => 30, // TODO-AHLI-GIZI
            'Brokoli' => 60, // TODO-AHLI-GIZI
            'Mentega' => 680, // TODO-AHLI-GIZI
            'Susu sapi cair' => 40, // TODO-AHLI-GIZI
            'Keju cheddar' => 260, // TODO-AHLI-GIZI
            'Beras merah' => 0, // TODO-AHLI-GIZI
        ];

        foreach ($foods as $item) {
            $harga = $item['harga'];
            unset($item['harga']);

            $item['kelompok_who'] = $kelompokWhoMap[$item['nama']] ?? null;
            $item['vitamin_a'] = $vitaminAMap[$item['nama']] ?? 0;
            $item['bukan_kelompok'] = in_array($item['nama'], $bukanKelompokList, true);
            $item['mengandung_telur'] = in_array($item['nama'], ['Telur ayam', 'Telur puyuh'], true); // R8
            $item['mengandung_madu'] = false; // R10
            $item['mengandung_kacang_utuh'] = false; // R10 // TODO-AHLI-GIZI: tandai bila ada bahan kacang utuh/pohon

            $food = Food::updateOrCreate(['kode' => $item['kode']], $item);

            FoodPrice::firstOrCreate(
                [
                    'food_id' => $food->id,
                    'wilayah' => 'nasional',
                ],
                [
                    'harga_per_100g' => $harga,
                    'tanggal_pembaruan' => now(),
                    'sumber' => 'Pasar Tradisional (Rata-rata Nasional)',
                ]
            );
        }
    }
}
