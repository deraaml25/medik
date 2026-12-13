<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Child;
use App\Models\Food;
use App\Models\FoodLog;
use App\Models\FoodPrice;
use App\Models\Measurement;
use App\Models\NutritionStatus;
use App\Models\PanduanMpasi;
use App\Models\RecipeIngredient;
use App\Models\RecipeTemplate;
use App\Models\User;
use App\Services\FoodLogService;
use App\Services\RekomendasiMenuService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class P3P4P5Test extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeChildWithStatus(User $user, int $usiaBulan = 10, string $level = 'hijau', array $alergi = []): Child
    {
        $child = Child::create([
            'user_id' => $user->id,
            'nama_panggilan' => 'AnakUji',
            'tanggal_lahir' => Carbon::today()->subMonths($usiaBulan)->toDateString(),
            'jenis_kelamin' => 'L',
            'alergi' => $alergi,
            'masih_asi' => true,
        ]);

        $m = Measurement::create([
            'child_id' => $child->id,
            'tanggal' => Carbon::today()->subDays(3)->toDateString(),
            'bb' => 8.5,
            'tb' => 72.0,
            'cara_ukur' => 'berbaring',
        ]);

        NutritionStatus::create([
            'measurement_id' => $m->id,
            'z_bbu' => $level === 'merah' ? -3.5 : 0.0,
            'z_tbu' => 0.0,
            'z_bbtb' => $level === 'merah' ? -3.2 : 0.0,
            'kategori_bbu' => 'Normal',
            'kategori_tbu' => 'Normal',
            'kategori_bbtb' => 'Gizi baik',
            'level' => $level,
            'perlu_verifikasi' => false,
        ]);

        return $child;
    }

    public function test_p3_weekly_plan_respects_rules_cache_and_rujukan(): void
    {
        Cache::flush();
        $user = User::factory()->create(['role' => 'ortu']);
        $child = $this->makeChildWithStatus($user, 10, 'hijau', ['udang']);

        $service = new RekomendasiMenuService;
        $plan = $service->susunRencanaMingguan($child, 10, 'hijau', 50000);

        $this->assertTrue($plan['tersedia']);
        $this->assertCount(7, $plan['hari']);

        // Tidak boleh ada 2 hari berturut-turut dengan resep sama & maks 2x/minggu
        $counts = [];
        $prevIds = [];
        foreach ($plan['hari'] as $hari) {
            $ids = array_column($hari['menu'], 'id');
            $this->assertEmpty(array_intersect($ids, $prevIds));
            foreach ($ids as $id) {
                $counts[$id] = ($counts[$id] ?? 0) + 1;
                $this->assertLessThanOrEqual(2, $counts[$id]);
            }
            $prevIds = $ids;
        }

        // Mode rujukan tidak menampilkan rencana mingguan
        $rujukanPlan = $service->susunRencanaMingguan($child, 10, 'merah', 50000);
        $this->assertFalse($rujukanPlan['tersedia']);

        // Cache invalidation saat harga berubah
        $fp = FoodPrice::first();
        if ($fp) {
            $fp->touch();
            $plan2 = $service->susunRencanaMingguan($child, 10, 'hijau', 50000);
            $this->assertTrue($plan2['tersedia']);
        }
    }

    public function test_rencana_mingguan_memakai_harga_terbaru_setelah_admin_update(): void
    {
        Cache::flush();
        $user = User::factory()->create(['role' => 'ortu']);
        $child = $this->makeChildWithStatus($user, 10);
        $service = new RekomendasiMenuService;

        $plan = $service->susunRencanaMingguan($child, 10, 'hijau', 50000);
        $bahan = $plan['hari'][0]['menu'][0]['bahan'][0];
        $hargaBaru = (int) max(1, floor($bahan['harga_100g'] / 2));

        // Pastikan versi cache (max updated_at harga) pasti berubah.
        $this->travel(1)->minutes();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->post(route('admin.harga.update'), ['harga' => [$bahan['food_id'] => $hargaBaru]])
            ->assertRedirect();

        $planBaru = $service->susunRencanaMingguan($child, 10, 'hijau', 50000);
        $hargaTerpakai = collect($planBaru['hari'])
            ->flatMap(fn ($h) => $h['menu'])
            ->flatMap(fn ($m) => $m['bahan'])
            ->where('food_id', $bahan['food_id'])
            ->pluck('harga_100g')
            ->unique()
            ->values()
            ->all();

        $this->assertNotEmpty($hargaTerpakai);
        $this->assertEquals([$hargaBaru], $hargaTerpakai);
    }

    public function test_rencana_mingguan_memakai_harga_cadangan_sama_dengan_menu_harian(): void
    {
        Cache::flush();
        $user = User::factory()->create(['role' => 'ortu']);
        $child = $this->makeChildWithStatus($user, 10);
        $food = Food::create(['kode' => 'uji_tanpa_harga', 'nama' => 'Bahan Tanpa Harga', 'kelompok_pangan' => 'Lainnya', 'energi' => 0, 'protein' => 0, 'zat_besi' => 0, 'seng' => 0]);
        RecipeTemplate::query()->update(['status_validasi' => false]);
        for ($i = 1; $i <= 3; $i++) {
            $r = RecipeTemplate::create(['nama' => "Resep Tanpa Harga {$i}", 'kategori' => 'utama', 'tekstur' => 'lumat', 'langkah' => 'Masak.', 'status_validasi' => true]);
            RecipeIngredient::create(['recipe_id' => $r->id, 'food_id' => $food->id, 'gram_dasar_6_8_bulan' => 50]);
        }

        $plan = (new RekomendasiMenuService)->susunRencanaMingguan($child, 10, 'hijau', 50000);

        $this->assertEquals(2000.0, $plan['hari'][0]['menu'][0]['bahan'][0]['harga_100g']);
    }

    public function test_rencana_mingguan_saring_alergen_tanpa_peka_huruf_besar(): void
    {
        Cache::flush();
        $user = User::factory()->create(['role' => 'ortu']);
        $child = $this->makeChildWithStatus($user, 10, 'hijau', ['Udang']);
        $udang = Food::where('alergen', 'udang')->firstOrFail();
        $beras = Food::where('kode', 'beras')->firstOrFail();

        RecipeTemplate::query()->update(['status_validasi' => false]);
        foreach ([$udang, $udang, $udang, $beras, $beras, $beras] as $i => $food) {
            $r = RecipeTemplate::create(['nama' => "Resep Alergen {$i}", 'kategori' => 'utama', 'tekstur' => 'lumat', 'langkah' => 'Masak.', 'status_validasi' => true]);
            RecipeIngredient::create(['recipe_id' => $r->id, 'food_id' => $food->id, 'gram_dasar_6_8_bulan' => 30]);
        }

        $plan = (new RekomendasiMenuService)->susunRencanaMingguan($child, 10, 'hijau', 50000);

        $foodIds = collect($plan['hari'])
            ->flatMap(fn ($h) => $h['menu'])
            ->flatMap(fn ($m) => $m['bahan'])
            ->pluck('food_id');
        $this->assertNotEmpty($foodIds);
        $this->assertNotContains($udang->id, $foodIds->all());
    }

    public function test_rencana_mingguan_tidak_memuat_field_yang_tidak_ada_di_tabel(): void
    {
        Cache::flush();
        $user = User::factory()->create(['role' => 'ortu']);
        $child = $this->makeChildWithStatus($user, 10);

        $plan = (new RekomendasiMenuService)->susunRencanaMingguan($child, 10, 'hijau', 50000);
        $bahan = $plan['hari'][0]['menu'][0]['bahan'][0];

        foreach (['urt', 'satuan_eceran', 'gram_per_eceran', 'harga_per_eceran', 'stok_dapur'] as $kunci) {
            $this->assertArrayNotHasKey($kunci, $bahan);
        }
        $this->assertArrayHasKey('harga_100g', $bahan);
    }

    public function test_p3_200_dummy_recipes_complete_under_one_second(): void
    {
        Cache::flush();
        $user = User::factory()->create(['role' => 'ortu']);
        $child = $this->makeChildWithStatus($user, 10);
        $food = Food::first();

        for ($i = 1; $i <= 200; $i++) {
            $r = RecipeTemplate::create([
                'nama' => "Resep Dummy {$i}",
                'kategori' => 'utama',
                'tekstur' => 'lumat',
                'langkah' => 'Masak.',
                'status_validasi' => true,
            ]);
            RecipeIngredient::create([
                'recipe_id' => $r->id,
                'food_id' => $food->id,
                'gram_dasar_6_8_bulan' => 30,
            ]);
        }

        $start = microtime(true);
        $plan = (new RekomendasiMenuService)->susunRencanaMingguan($child, 10, 'hijau', 50000);
        $elapsed = microtime(true) - $start;

        $this->assertTrue($plan['tersedia']);
        $this->assertLessThan(1.0, $elapsed);
    }

    public function test_p4_panduan_mpasi_validation_and_honey_filter(): void
    {
        $this->assertSame(0, PanduanMpasi::whereNull('referensi_id')->orWhere('referensi_id', '')->count());

        $unvalidated = PanduanMpasi::create([
            'kategori' => 'uji',
            'usia_min_bulan' => 6,
            'usia_maks_bulan' => 23,
            'judul' => 'Kartu Belum Validasi Rahasia',
            'isi' => 'Isi uji.',
            'referensi_id' => 'R5',
            'status_validasi' => false,
        ]);

        $user = User::factory()->create(['role' => 'ortu']);
        $this->makeChildWithStatus($user, 10);

        $this->actingAs($user)->get('/resep')
            ->assertOk()
            ->assertDontSee('Kartu Belum Validasi Rahasia');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.validasi.panduan', $unvalidated->id))
            ->assertRedirect();

        $this->assertTrue($unvalidated->fresh()->status_validasi);
        $log = AuditLog::where('objek', 'panduan_mpasi:'.$unvalidated->id)->firstOrFail();
        $this->assertStringStartsWith('Memvalidasi panduan: Kartu Belum Validasi Rahasia', $log->detail);
        $this->assertNotNull($log->waktu);

        // Madu tersaring untuk anak < 12 bulan
        $madu = Food::create([
            'kode' => 'MADU1',
            'nama' => 'Madu Murni',
            'kelompok_pangan' => 'lainnya',
            'mengandung_madu' => true,
            'energi' => 300,
            'protein' => 0,
            'zat_besi' => 0,
            'seng' => 0,
        ]);
        $resepMadu = RecipeTemplate::create([
            'nama' => 'Bubur Madu Uji',
            'kategori' => 'utama',
            'tekstur' => 'lumat',
            'langkah' => 'Campur.',
            'status_validasi' => true,
        ]);
        RecipeIngredient::create([
            'recipe_id' => $resepMadu->id,
            'food_id' => $madu->id,
            'gram_dasar_6_8_bulan' => 10,
        ]);

        $child10 = $this->makeChildWithStatus($user, 10);
        $hasil = (new RekomendasiMenuService)->susunMenu($child10, 10, 'hijau', 0, 50000);
        foreach ($hasil['menu'] as $m) {
            $this->assertNotSame('Bubur Madu Uji', $m['nama']);
        }
    }

    public function test_p5_food_logs_policy_actual_diversity_reaction_and_cascade(): void
    {
        $userA = User::factory()->create(['role' => 'ortu']);
        $userB = User::factory()->create(['role' => 'ortu']);
        $childA = $this->makeChildWithStatus($userA, 10);
        $childB = $this->makeChildWithStatus($userB, 10);

        // IDOR: User A tidak bisa mencatat untuk anak User B
        $this->actingAs($userA)->post('/food-logs', [
            'child_id' => $childB->id,
            'waktu_makan' => 'pagi',
            'porsi_habis' => 'habis',
        ])->assertForbidden();

        // Catat makan dengan sedikit & menolak
        $this->actingAs($userA)->post('/food-logs', [
            'child_id' => $childA->id,
            'waktu_makan' => 'pagi',
            'deskripsi_bebas' => 'Telur kukus',
            'kelompok_manual' => ['telur'],
            'porsi_habis' => 'sedikit',
            'reaksi' => 'ruam',
        ])->assertSessionHas('reaksi_alert');

        $this->actingAs($userA)->post('/food-logs', [
            'child_id' => $childA->id,
            'waktu_makan' => 'siang',
            'deskripsi_bebas' => 'Bubur ikan',
            'kelompok_manual' => ['daging_ikan'],
            'porsi_habis' => 'menolak',
        ]);

        $foodLogService = new FoodLogService;
        $skor = $foodLogService->skorKeragamanAktualHariIni($childA, today()->toDateString());
        // 'telur' (sedikit tetap dihitung) + 'asi' (masih_asi = true) = 2; 'daging_ikan' (menolak) tidak dihitung
        $this->assertSame(2, $skor['skor']);

        $pesanTenang = $foodLogService->pesanReaksi('ruam');
        $pesanDarurat = $foodLogService->pesanReaksi('sesak');
        $this->assertSame('tenang', $pesanTenang['tingkat']);
        $this->assertSame('darurat', $pesanDarurat['tingkat']);
        $this->assertStringNotContainsString('diagnosis', strtolower($pesanTenang['pesan']));

        // Cascade delete saat anak dihapus
        $childId = $childA->id;
        $childA->delete();
        $this->assertSame(0, FoodLog::where('child_id', $childId)->count());
    }
}
