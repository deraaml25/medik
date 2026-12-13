<?php

namespace Database\Seeders;

use App\Models\Food;
use App\Models\RecipeIngredient;
use App\Models\RecipeTemplate;
use Illuminate\Database\Seeder;

class RecipeSeeder extends Seeder
{
    /**
     * Seeder 22 resep MP-ASI pangan lokal:
     * - 7 resep dasar SUAP SEHAT
     * - 9 resep MP-ASI usia 6–23 bulan dari Buku Resep Makanan Lokal Balita dan Ibu Hamil (Kemenkes RI)
     * - 6 resep padat gizi kategori menengah–premium
     * Seluruh gram dasar dinormalisasi ke basis usia 6–8 bulan (faktor 1x).
     * usia_min_bulan & tekstur: lumat (6–8), lembik/cincang (9–11), keluarga (12–23) mengikuti R9.
     */
    public function run(): void
    {
        $recipes = [
            // 7 Resep Awal
            [
                'nama' => 'Bubur lele bayam',
                'langkah' => 'Kukus lele, buang duri. Masak beras jadi bubur, masukkan bayam dan lele, tambah minyak/santan. Saring sesuai tekstur usia anak.',
                'status_validasi' => true,
                'usia_min_bulan' => 6, // R9 // TODO-AHLI-GIZI
                'tekstur' => 'lumat', // R9
                'ingredients' => [
                    ['kode' => 'beras', 'gram' => 20],
                    ['kode' => 'lele', 'gram' => 20],
                    ['kode' => 'bayam', 'gram' => 15],
                    ['kode' => 'minyak', 'gram' => 3],
                ],
            ],
            [
                'nama' => 'Tim hati ayam wortel',
                'langkah' => 'Rebus hati ayam dan wortel sampai empuk, tim bersama beras dan minyak. Hati ayam sangat kaya zat besi untuk cegah anemia.',
                'status_validasi' => true,
                'usia_min_bulan' => 6, // R9 // TODO-AHLI-GIZI
                'tekstur' => 'lumat', // R9
                'ingredients' => [
                    ['kode' => 'beras', 'gram' => 20],
                    ['kode' => 'hati', 'gram' => 15],
                    ['kode' => 'wortel', 'gram' => 20],
                    ['kode' => 'minyak', 'gram' => 3],
                ],
            ],
            [
                'nama' => 'Bubur telur labu kuning',
                'langkah' => 'Masak beras dan labu kuning sampai lunak, masukkan telur kocok saat mendidih, aduk merata sampai matang penuh dan lembut.',
                'status_validasi' => true,
                'usia_min_bulan' => 6, // R9 // TODO-AHLI-GIZI
                'tekstur' => 'lumat', // R9
                'ingredients' => [
                    ['kode' => 'beras', 'gram' => 20],
                    ['kode' => 'telur', 'gram' => 25],
                    ['kode' => 'labu', 'gram' => 25],
                    ['kode' => 'minyak', 'gram' => 3],
                ],
            ],
            [
                'nama' => 'Bubur ayam kentang',
                'langkah' => 'Rebus kentang, daging ayam cincang, wortel, dan sedikit minyak hingga lunak. Haluskan atau cincang sesuai tekstur usia anak.',
                'status_validasi' => true,
                'usia_min_bulan' => 6, // R9 // TODO-AHLI-GIZI
                'tekstur' => 'lumat', // R9
                'ingredients' => [
                    ['kode' => 'kentang', 'gram' => 40],
                    ['kode' => 'ayam', 'gram' => 20],
                    ['kode' => 'wortel', 'gram' => 15],
                    ['kode' => 'minyak', 'gram' => 3],
                ],
            ],
            [
                'nama' => 'Tim tahu tempe bayam',
                'langkah' => 'Kukus tahu dan tempe hingga matang, tim bersama beras dan daun bayam muda. Tambahkan santan/minyak kelapa untuk lemak sehat.',
                'status_validasi' => true,
                'usia_min_bulan' => 6, // R9 // TODO-AHLI-GIZI
                'tekstur' => 'lumat', // R9
                'ingredients' => [
                    ['kode' => 'beras', 'gram' => 20],
                    ['kode' => 'tahu', 'gram' => 25],
                    ['kode' => 'tempe', 'gram' => 15],
                    ['kode' => 'bayam', 'gram' => 15],
                    ['kode' => 'minyak', 'gram' => 3],
                ],
            ],
            [
                'nama' => 'Puree pisang alpukat',
                'langkah' => 'Kupas pisang matang dan alpukat mentega. Lumatkan bersama menggunakan garpu atau saringan kawat. Sangat lezat untuk makanan selingan.',
                'status_validasi' => true,
                'usia_min_bulan' => 6, // R9 // TODO-AHLI-GIZI
                'tekstur' => 'lumat', // R9
                'ingredients' => [
                    ['kode' => 'pisang', 'gram' => 40],
                    ['kode' => 'alpukat', 'gram' => 25],
                ],
            ],
            [
                'nama' => 'Ubi ikan lele',
                'langkah' => 'Kukus ubi jalar, wortel, dan fillet ikan lele hingga matang empuk. Haluskan bersama minyak kelapa sesuai tahap tekstur anak.',
                'status_validasi' => true,
                'usia_min_bulan' => 6, // R9 // TODO-AHLI-GIZI
                'tekstur' => 'lumat', // R9
                'ingredients' => [
                    ['kode' => 'ubi', 'gram' => 40],
                    ['kode' => 'lele', 'gram' => 20],
                    ['kode' => 'wortel', 'gram' => 15],
                    ['kode' => 'minyak', 'gram' => 3],
                ],
            ],

            // 9 Resep dari Buku Resep Makanan Lokal Balita dan Ibu Hamil (Kemenkes RI)
            [
                'nama' => 'Bubur Singkong Kukuruyuk Saus Jeruk',
                'langkah' => 'Rebus air kaldu ayam, masukkan singkong putih rebus halus, ikan kembung cincang, daging ayam, dan minyak kelapa, aduk hingga setengah matang. Masukkan bayam iris halus dan aduk hingga matang. Angkat, haluskan sesuai tekstur usia anak, lalu tuang perasan sari jeruk manis sebelum disajikan.',
                'status_validasi' => true,
                'usia_min_bulan' => 6, // R9 // TODO-AHLI-GIZI
                'tekstur' => 'lumat', // R9
                'ingredients' => [
                    ['kode' => 'singkong', 'gram' => 60],
                    ['kode' => 'kembung', 'gram' => 20],
                    ['kode' => 'ayam', 'gram' => 10],
                    ['kode' => 'bayam', 'gram' => 20],
                    ['kode' => 'minyak', 'gram' => 5],
                    ['kode' => 'jeruk', 'gram' => 10],
                ],
            ],
            [
                'nama' => 'Bubur Ikan Jagung',
                'langkah' => 'Rebus ikan, tempe, dan potongan pisang kepok hingga matang. Sesaat akan matang masukkan daun kangkung iris tipis, angkat lalu saring atau cincang sesuai usia. Cairkan tepung jagung dengan sedikit air, masak bersama sisa air dan minyak kelapa hingga mengental. Campurkan hasil olahan ikan dan sayur, aduk rata.',
                'status_validasi' => true,
                'usia_min_bulan' => 6, // R9 // TODO-AHLI-GIZI
                'tekstur' => 'lumat', // R9
                'ingredients' => [
                    ['kode' => 'tepung_jagung', 'gram' => 15],
                    ['kode' => 'kembung', 'gram' => 10],
                    ['kode' => 'tempe', 'gram' => 5],
                    ['kode' => 'pisang', 'gram' => 25],
                    ['kode' => 'kangkung', 'gram' => 20],
                    ['kode' => 'minyak', 'gram' => 5],
                ],
            ],
            [
                'nama' => 'Nasi Tim Ikan Telur Puyuh Wortel',
                'langkah' => 'Masukkan beras, ikan segar halus, telur puyuh, dan minyak kelapa ke dalam mangkok tim. Tambahkan air kaldu lalu tim hingga setengah matang. Masukkan wortel dan tomat cincang, tim kembali sampai matang lunak. Angkat dan sajikan dengan saus pepaya halus.',
                'status_validasi' => true,
                'usia_min_bulan' => 9, // R9 // TODO-AHLI-GIZI: nasi tim
                'tekstur' => 'lembik', // R9
                'ingredients' => [
                    ['kode' => 'beras', 'gram' => 16.7],
                    ['kode' => 'mujair', 'gram' => 13.3],
                    ['kode' => 'telur_puyuh', 'gram' => 6.7],
                    ['kode' => 'wortel', 'gram' => 10],
                    ['kode' => 'tomat', 'gram' => 6.7],
                    ['kode' => 'minyak', 'gram' => 3.3],
                    ['kode' => 'pepaya', 'gram' => 33.3],
                ],
            ],
            [
                'nama' => 'Nasi Tim Ayam Lele Cincang + Sari Jeruk',
                'langkah' => 'Tumis bawang merah, bawang putih, dan irisan bawang bombay dengan sedikit minyak hingga harum. Masukkan daging ayam cincang, daging ikan lele tanpa duri, dan wortel, tambah air secukupnya lalu masak hingga matang dan mengental. Tuang ke atas tim nasi hangat sesuai tekstur usia dan sajikan bersama jeruk manis.',
                'status_validasi' => true,
                'usia_min_bulan' => 9, // R9 // TODO-AHLI-GIZI: nasi tim cincang
                'tekstur' => 'lembik', // R9
                'ingredients' => [
                    ['kode' => 'beras', 'gram' => 13.3],
                    ['kode' => 'ayam', 'gram' => 10],
                    ['kode' => 'lele', 'gram' => 6.7],
                    ['kode' => 'wortel', 'gram' => 6.7],
                    ['kode' => 'minyak', 'gram' => 3.3],
                    ['kode' => 'jeruk', 'gram' => 33.3],
                ],
            ],
            [
                'nama' => 'Nasi Tim Ikan Telur Sayuran',
                'langkah' => 'Masak kaldu ayam, beras/nasi, minyak kelapa, dan ikan kembung suwir halus hingga lunak menjadi tim lembut. Masukkan irisan sawi hijau dan tomat cincang, masak hingga layu dan matang. Tuangkan kocokan telur puyuh, aduk perlahan sampai matang merata.',
                'status_validasi' => true,
                'usia_min_bulan' => 9, // R9 // TODO-AHLI-GIZI: nasi tim
                'tekstur' => 'lembik', // R9
                'ingredients' => [
                    ['kode' => 'beras', 'gram' => 16.7],
                    ['kode' => 'telur_puyuh', 'gram' => 13.3],
                    ['kode' => 'kembung', 'gram' => 5],
                    ['kode' => 'sawi', 'gram' => 6.7],
                    ['kode' => 'tomat', 'gram' => 13.3],
                    ['kode' => 'minyak', 'gram' => 1.7],
                ],
            ],
            [
                'nama' => 'Tim Ikan Manado',
                'langkah' => 'Masukkan jagung muda pipil tumbuk kasar, labu kuning potong dadu, ikan segar cincang, dan telur ayam ke dalam mangkok tim. Tambahkan air kaldu lalu tim hingga setengah matang. Masukkan daun kangkung iris, tomat buang kulit, potongan pisang, dan minyak kelapa, tim lagi hingga semua bahan matang lunak.',
                'status_validasi' => true,
                'usia_min_bulan' => 9, // R9 // TODO-AHLI-GIZI: jagung tumbuk kasar
                'tekstur' => 'lembik', // R9
                'ingredients' => [
                    ['kode' => 'jagung', 'gram' => 27.3],
                    ['kode' => 'labu', 'gram' => 27.3],
                    ['kode' => 'mujair', 'gram' => 13.6],
                    ['kode' => 'telur', 'gram' => 4.5],
                    ['kode' => 'kangkung', 'gram' => 6.8],
                    ['kode' => 'tomat', 'gram' => 4.5],
                    ['kode' => 'pisang', 'gram' => 22.7],
                    ['kode' => 'minyak', 'gram' => 2.3],
                ],
            ],
            [
                'nama' => 'Soto Lamongan + Jeruk',
                'langkah' => 'Rebus daging ayam dengan serai, daun salam, dan lengkuas hingga empuk. Tumis bumbu kuning (bawang, kunyit, jahe, kemiri) dengan sedikit minyak lalu masukkan ke rebusan ayam. Siapkan nasi lunak, soun rendam, wortel rebus, suwiran ayam, dan telur puyuh rebus, siram kuah soto hangat dan lengkapi dengan jeruk manis.',
                'status_validasi' => true,
                'usia_min_bulan' => 12, // R9 // TODO-AHLI-GIZI: soto berbumbu dengan soun
                'tekstur' => 'keluarga', // R9
                'ingredients' => [
                    ['kode' => 'beras', 'gram' => 11.4],
                    ['kode' => 'ayam', 'gram' => 11.4],
                    ['kode' => 'soun', 'gram' => 4.5],
                    ['kode' => 'telur_puyuh', 'gram' => 4.5],
                    ['kode' => 'wortel', 'gram' => 6.8],
                    ['kode' => 'minyak', 'gram' => 1.1],
                    ['kode' => 'jeruk', 'gram' => 22.7],
                ],
            ],
            [
                'nama' => 'Sup Ikan Air Tawar Labu Kuning',
                'langkah' => 'Didihkan kaldu, masukkan minyak, kentang potong dadu, kacang merah empuk, dan labu kuning hingga setengah matang. Masukkan suwiran ikan mujair tanpa duri dan masak hingga matang. Tuang tomat dadu dan kocokan telur puyuh sambil diaduk perlahan sampai berserabut matang.',
                'status_validasi' => true,
                'usia_min_bulan' => 9, // R9 // TODO-AHLI-GIZI: potongan dadu, kacang merah
                'tekstur' => 'lembik', // R9
                'ingredients' => [
                    ['kode' => 'kentang', 'gram' => 31.8],
                    ['kode' => 'labu', 'gram' => 22.7],
                    ['kode' => 'mujair', 'gram' => 11.4],
                    ['kode' => 'telur_puyuh', 'gram' => 4.5],
                    ['kode' => 'kacang_merah', 'gram' => 2.3],
                    ['kode' => 'tomat', 'gram' => 11.4],
                    ['kode' => 'minyak', 'gram' => 2.3],
                ],
            ],
            [
                'nama' => 'Nugget Sayuran Ayam Ubi',
                'langkah' => 'Haluskan ubi jalar rebus, campur rata dengan bayam cincang, wortel parut, daging ayam giling, bawang putih halus, dan sebagian kocokan telur. Bentuk bulat pipih seukuran gigitan anak, celupkan ke sisa kocokan telur, lalu goreng dalam minyak hangat secukupnya hingga matang keemasan.',
                'status_validasi' => true,
                'usia_min_bulan' => 9, // R9 // TODO-AHLI-GIZI: finger food
                'tekstur' => 'lembik', // R9
                'ingredients' => [
                    ['kode' => 'ubi', 'gram' => 34.1],
                    ['kode' => 'telur', 'gram' => 11.4],
                    ['kode' => 'ayam', 'gram' => 6.8],
                    ['kode' => 'bayam', 'gram' => 11.4],
                    ['kode' => 'wortel', 'gram' => 4.5],
                    ['kode' => 'minyak', 'gram' => 2.3],
                ],
            ],

            // 6 Resep Padat Gizi Kategori Menengah–Premium
            [
                'nama' => 'Nasi Bola-bola Daging Sapi Brokoli',
                'langkah' => 'Tumis bawang putih dengan mentega hingga harum, masukkan daging sapi giling dan tempe tumbuk hingga matang. Masak beras merah jadi nasi tim lunak, sajikan bersama bola-bola daging sapi dan kuntum brokoli kukus cincang halus.',
                'status_validasi' => true,
                'usia_min_bulan' => 9, // R9 // TODO-AHLI-GIZI: finger food, beras merah
                'tekstur' => 'lembik', // R9
                'ingredients' => [
                    ['kode' => 'beras_merah', 'gram' => 20],
                    ['kode' => 'daging_sapi', 'gram' => 30],
                    ['kode' => 'tempe', 'gram' => 10],
                    ['kode' => 'brokoli', 'gram' => 20],
                    ['kode' => 'mentega', 'gram' => 5],
                ],
            ],
            [
                'nama' => 'Tim Kentang Ikan Tenggiri Susu Keju',
                'langkah' => 'Kukus kentang, fillet ikan tenggiri, dan brokoli hingga empuk. Masak kembali sebentar dengan susu sapi cair, mentega, dan keju parut hingga mengental lembut. Saring atau cincang sesuai tekstur usia anak.',
                'status_validasi' => true,
                'usia_min_bulan' => 12, // R9 // TODO-AHLI-GIZI: memakai susu sapi cair, dipilih konservatif
                'tekstur' => 'lembik', // R9
                'ingredients' => [
                    ['kode' => 'kentang', 'gram' => 40],
                    ['kode' => 'tenggiri', 'gram' => 25],
                    ['kode' => 'brokoli', 'gram' => 15],
                    ['kode' => 'susu_uht', 'gram' => 40],
                    ['kode' => 'keju', 'gram' => 10],
                    ['kode' => 'mentega', 'gram' => 3],
                ],
            ],
            [
                'nama' => 'Bubur Udang Tahu Keju',
                'langkah' => 'Tumis udang kupas cincang dengan mentega sampai berubah warna. Masukkan ke dalam bubur beras bersama tahu putih halus dan wortel parut. Menjelang diangkat taburkan keju cheddar parut dan aduk rata.',
                'status_validasi' => true,
                'usia_min_bulan' => 9, // R9 // TODO-AHLI-GIZI: udang cincang
                'tekstur' => 'lembik', // R9
                'ingredients' => [
                    ['kode' => 'beras', 'gram' => 20],
                    ['kode' => 'udang', 'gram' => 25],
                    ['kode' => 'tahu', 'gram' => 20],
                    ['kode' => 'wortel', 'gram' => 15],
                    ['kode' => 'keju', 'gram' => 10],
                    ['kode' => 'mentega', 'gram' => 3],
                ],
            ],
            [
                'nama' => 'Tim Beras Merah Hati Sapi Brokoli',
                'langkah' => 'Rebus hati sapi hingga matang dan tidak amis, cincang halus. Tim bersama beras merah, tomat buang biji, brokoli cincang, dan mentega hingga lunak dan menyatu lembut.',
                'status_validasi' => true,
                'usia_min_bulan' => 9, // R9 // TODO-AHLI-GIZI: beras merah
                'tekstur' => 'lembik', // R9
                'ingredients' => [
                    ['kode' => 'beras_merah', 'gram' => 20],
                    ['kode' => 'hati_sapi', 'gram' => 25],
                    ['kode' => 'brokoli', 'gram' => 20],
                    ['kode' => 'tomat', 'gram' => 15],
                    ['kode' => 'mentega', 'gram' => 5],
                ],
            ],
            [
                'nama' => 'Bubur Daging Sapi Saus Susu Labu',
                'langkah' => 'Masak beras dan labu kuning potong dadu hingga menjadi bubur lembut. Tumis daging sapi giling dengan mentega lalu campurkan ke bubur bersama susu cair, aduk hingga creamy dan matang sempurna.',
                'status_validasi' => true,
                'usia_min_bulan' => 12, // R9 // TODO-AHLI-GIZI: memakai susu sapi cair, dipilih konservatif
                'tekstur' => 'lembik', // R9
                'ingredients' => [
                    ['kode' => 'beras', 'gram' => 20],
                    ['kode' => 'daging_sapi', 'gram' => 25],
                    ['kode' => 'labu', 'gram' => 25],
                    ['kode' => 'susu_uht', 'gram' => 40],
                    ['kode' => 'mentega', 'gram' => 3],
                ],
            ],
            [
                'nama' => 'Puree Alpukat Pisang Susu Keju',
                'langkah' => 'Lumatkan daging buah alpukat mentega dan pisang matang dengan garpu. Campurkan susu cair dan parutan keju cheddar, aduk hingga lembut sebagai menu selingan padat energi.',
                'status_validasi' => true,
                'usia_min_bulan' => 12, // R9 // TODO-AHLI-GIZI: memakai susu sapi cair, dipilih konservatif
                'tekstur' => 'lumat', // R9
                'ingredients' => [
                    ['kode' => 'alpukat', 'gram' => 40],
                    ['kode' => 'pisang', 'gram' => 30],
                    ['kode' => 'susu_uht', 'gram' => 40],
                    ['kode' => 'keju', 'gram' => 10],
                ],
            ],
        ];

        foreach ($recipes as $data) {
            $ingredients = $data['ingredients'];
            unset($data['ingredients']);

            $recipe = RecipeTemplate::updateOrCreate(['nama' => $data['nama']], $data);

            // Bersihkan ingredients lama
            $recipe->ingredients()->delete();

            foreach ($ingredients as $ing) {
                $food = Food::where('kode', $ing['kode'])->first();
                if ($food) {
                    RecipeIngredient::create([
                        'recipe_id' => $recipe->id,
                        'food_id' => $food->id,
                        'gram_dasar_6_8_bulan' => $ing['gram'],
                    ]);
                }
            }
        }
    }
}
