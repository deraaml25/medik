<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Food;
use App\Models\Measurement;
use App\Models\NutritionStatus;
use App\Models\RecipeIngredient;
use App\Models\RecipeTemplate;
use App\Models\User;
use App\Services\RekomendasiMenuService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SyaratGiziMenuTest extends TestCase
{
    use DatabaseTransactions;

    public function test_batas_syarat_energi_dan_keragaman(): void
    {
        $s = new RekomendasiMenuService;

        $this->assertTrue($s->memenuhiSyaratGizi(['persen_target_energi' => 80.0, 'skor_keragaman' => 5]));
        $this->assertTrue($s->memenuhiSyaratGizi(['persen_target_energi' => 130.0, 'skor_keragaman' => 8]));
        $this->assertFalse($s->memenuhiSyaratGizi(['persen_target_energi' => 79.9, 'skor_keragaman' => 6]));
        $this->assertFalse($s->memenuhiSyaratGizi(['persen_target_energi' => 130.1, 'skor_keragaman' => 6]));
        $this->assertFalse($s->memenuhiSyaratGizi(['persen_target_energi' => 100.0, 'skor_keragaman' => 4]));
        $this->assertFalse($s->memenuhiSyaratGizi(['persen_target_energi' => null, 'skor_keragaman' => 6]));
    }

    public function test_menu_harian_memenuhi_syarat_bila_ada_kombinasi_lolos(): void
    {
        $child = new Child(['nama_panggilan' => 'Uji', 'jenis_kelamin' => 'L', 'alergi' => [], 'masih_asi' => true]);

        $hasil = (new RekomendasiMenuService)->susunMenu($child, 12.0, 'hijau', 0, 25000);

        $this->assertTrue($hasil['syarat_gizi_terpenuhi']);
        $this->assertGreaterThanOrEqual(80, $hasil['gizi']['persen_target_energi']);
        $this->assertLessThanOrEqual(130, $hasil['gizi']['persen_target_energi']);
        $this->assertGreaterThanOrEqual(5, $hasil['gizi']['skor_keragaman']);
    }

    public function test_tanpa_kombinasi_lolos_tetap_tampil_menu_dengan_peringatan(): void
    {
        Cache::flush();
        // Hanya resep berbahan beras: maksimal 2 kelompok (pokok + ASI), tidak mungkin lolos MDD.
        RecipeTemplate::query()->update(['status_validasi' => false]);
        $beras = Food::where('kode', 'beras')->firstOrFail();
        for ($i = 1; $i <= 4; $i++) {
            $r = RecipeTemplate::create(['nama' => "Bubur Beras Uji {$i}", 'kategori' => 'utama', 'tekstur' => 'lumat', 'langkah' => 'Masak.', 'status_validasi' => true]);
            RecipeIngredient::create(['recipe_id' => $r->id, 'food_id' => $beras->id, 'gram_dasar_6_8_bulan' => 20]);
        }

        $ortu = User::factory()->create(['role' => 'ortu']);
        $child = Child::create([
            'user_id' => $ortu->id,
            'nama_panggilan' => 'Anak Uji Syarat',
            'tanggal_lahir' => Carbon::today()->subMonths(10)->toDateString(),
            'jenis_kelamin' => 'L',
            'masih_asi' => true,
        ]);
        $m = Measurement::create(['child_id' => $child->id, 'tanggal' => Carbon::today()->toDateString(), 'bb' => 8.5, 'tb' => 72.0, 'cara_ukur' => 'berbaring']);
        NutritionStatus::create([
            'measurement_id' => $m->id, 'z_bbu' => 0.0, 'z_tbu' => 0.0, 'z_bbtb' => 0.0,
            'kategori_bbu' => 'Normal', 'kategori_tbu' => 'Normal', 'kategori_bbtb' => 'Gizi baik',
            'level' => 'hijau', 'perlu_verifikasi' => false,
        ]);

        $hasil = (new RekomendasiMenuService)->susunMenu($child, 10.0, 'hijau', 0, 50000);
        $this->assertCount(3, $hasil['menu']);
        $this->assertFalse($hasil['syarat_gizi_terpenuhi']);

        $rencana = (new RekomendasiMenuService)->susunRencanaMingguan($child, 10.0, 'hijau', 50000);
        $this->assertFalse($rencana['hari'][0]['syarat_gizi_terpenuhi']);

        $this->actingAs($ortu)->get('/resep?anggaran=50000')
            ->assertOk()
            ->assertSee('menu ini belum memenuhi syarat kecukupan gizi harian')
            ->assertSee('Belum memenuhi syarat energi dan 5 kelompok pangan');
    }
}
