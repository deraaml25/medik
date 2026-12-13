<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Food;
use App\Models\Measurement;
use App\Models\NutritionStatus;
use App\Models\RecipeIngredient;
use App\Models\RecipeTemplate;
use App\Models\User;
use App\Services\GiziMenuService;
use App\Services\RekomendasiMenuService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class GiziMenuTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_manual_calculation_for_sample_recipe_matches(): void
    {
        $food = Food::create([
            'kode' => 'TEST01',
            'nama' => 'Beras Uji',
            'kelompok_pangan' => 'pokok',
            'kelompok_who' => 'pokok_umbi',
            'bukan_kelompok' => false,
            'hewani' => false,
            'energi' => 360.0,
            'protein' => 7.0,
            'zat_besi' => 1.0,
            'seng' => 1.2,
            'vitamin_a' => 600.0,
        ]);

        $resep = RecipeTemplate::create([
            'nama' => 'Bubur Uji',
            'kategori' => 'utama',
            'usia_min' => 6,
            'usia_max' => 24,
            'tekstur' => 'lumat',
            'langkah' => 'Masak hingga matang.',
            'aktif' => true,
        ]);

        RecipeIngredient::create([
            'recipe_id' => $resep->id,
            'food_id' => $food->id,
            'gram_dasar_6_8_bulan' => 50,
        ]);

        $service = new GiziMenuService;
        $hasil = $service->hitungResep($resep, 1.5); // 50 * 1.5 = 75g -> 0.75 * nilai per 100g

        $this->assertSame(270.0, $hasil['energi']);
        $this->assertSame(5.3, $hasil['protein']);
        $this->assertSame(0.8, $hasil['zat_besi']);
        $this->assertSame(0.9, $hasil['seng']);
        $this->assertSame(450.0, $hasil['vitamin_a']);
        $this->assertSame(['pokok_umbi'], $hasil['kelompok_who']);
    }

    public function test_diversity_score_respects_masih_asi_and_ignores_null_kelompok(): void
    {
        $service = new GiziMenuService;
        $tigaMenu = [
            [
                'gizi' => [
                    'energi' => 120,
                    'protein' => 4,
                    'zat_besi' => 1,
                    'seng' => 0.5,
                    'kelompok_who' => ['pokok_umbi', 'daging_ikan'],
                    'bahan_diabaikan' => ['Tahu'],
                ],
            ],
        ];

        $anakAsi = new Child(['masih_asi' => true]);
        $anakTanpaAsi = new Child(['masih_asi' => false]);

        $hasilAsi = $service->hitungHari($tigaMenu, $anakAsi, 9);
        $hasilTanpaAsi = $service->hitungHari($tigaMenu, $anakTanpaAsi, 9);

        $this->assertSame(3, $hasilAsi['skor_keragaman']);
        $this->assertSame(2, $hasilTanpaAsi['skor_keragaman']);
        $this->assertSame(['Tahu'], $hasilAsi['bahan_diabaikan']);
        $this->assertTrue($hasilAsi['flag_pangan_hewani']);
    }

    public function test_peringkat_kombinasi_prefers_diversity_and_lower_cost_over_most_expensive(): void
    {
        $service = new RekomendasiMenuService;

        $mahalKurangBeragam = [
            'total' => 25000,
            'gizi_hari' => [
                'flag_pangan_hewani' => true,
                'skor_keragaman' => 3,
                'persen_target_energi' => 100.0,
            ],
        ];
        $hematLebihBeragam = [
            'total' => 15000,
            'gizi_hari' => [
                'flag_pangan_hewani' => true,
                'skor_keragaman' => 5,
                'persen_target_energi' => 100.0,
            ],
        ];

        $terurut = $service->peringkatKombinasi([$mahalKurangBeragam, $hematLebihBeragam]);

        $this->assertSame(15000, $terurut[0]['total']);
    }

    public function test_allergen_recipes_are_excluded_for_child_with_allergy(): void
    {
        $user = User::factory()->create(['role' => 'ortu']);
        $child = Child::create([
            'user_id' => $user->id,
            'nama_panggilan' => 'Sari',
            'tanggal_lahir' => Carbon::today()->subMonths(10)->toDateString(),
            'jenis_kelamin' => 'P',
            'alergi' => ['telur'],
            'masih_asi' => true,
        ]);

        $hasil = (new RekomendasiMenuService)->susunMenu($child, 10, 'hijau', 0, 50000);
        foreach ($hasil['menu'] as $menu) {
            foreach ($menu['bahan'] as $b) {
                $this->assertStringNotContainsString('telur', strtolower($b['nama']));
            }
        }
    }

    public function test_resep_page_shows_gizi_summary_without_deficiency_words_and_hides_target_outside_6_to_23_months(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-15'));

        $user = User::factory()->create(['role' => 'ortu']);
        $child = Child::create([
            'user_id' => $user->id,
            'nama_panggilan' => 'Budi',
            'tanggal_lahir' => Carbon::today()->subMonths(9)->toDateString(),
            'jenis_kelamin' => 'L',
            'masih_asi' => true,
        ]);

        $measurement = Measurement::create([
            'child_id' => $child->id,
            'tanggal' => Carbon::today()->subDays(3)->toDateString(),
            'bb' => 8.8,
            'tb' => 72.0,
            'cara_ukur' => 'berbaring',
        ]);

        NutritionStatus::create([
            'measurement_id' => $measurement->id,
            'z_bbu' => 0.0,
            'z_tbu' => 0.0,
            'z_bbtb' => 0.0,
            'kategori_bbu' => 'Normal',
            'kategori_tbu' => 'Normal',
            'kategori_bbtb' => 'Gizi baik',
            'level' => 'hijau',
            'perlu_verifikasi' => false,
        ]);

        $response = $this->actingAs($user)->get('/resep');
        $response->assertOk();
        $response->assertSee('Ringkasan Gizi Hari Ini');
        $response->assertSee('Vitamin A');
        $response->assertSee('mcg RE');
        $response->assertSee('kontribusi MP-ASI terhadap AKG (ASI ikut menyumbang)');
        $response->assertSee('MP-ASI: ');
        $response->assertDontSee('defisiensi');
        $response->assertDontSee('kekurangan gizi');

        $giziLuarRentang = (new GiziMenuService)->hitungHari([], $child, 24.0);
        $this->assertNull($giziLuarRentang['target_energi_mpasi']);
    }

    public function test_hitung_hari_menjumlah_vitamin_a_dan_persen_akg(): void
    {
        $child = new Child(['nama_panggilan' => 'Uji', 'jenis_kelamin' => 'L', 'masih_asi' => true]);
        $menu = fn (float $vitA) => ['gizi' => ['energi' => 100, 'protein' => 3, 'zat_besi' => 1, 'seng' => 0.5, 'vitamin_a' => $vitA, 'kelompok_who' => [], 'bahan_diabaikan' => []]];

        $hasil = (new GiziMenuService)->hitungHari([$menu(50), $menu(100), $menu(50)], $child, 10.0);

        $this->assertSame(200.0, $hasil['vitamin_a']);
        $this->assertSame(50.0, $hasil['persen_akg']['vitamin_a']); // 200 / 400 mcg RE (R1)
    }
}
