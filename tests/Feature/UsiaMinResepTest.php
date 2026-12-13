<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Food;
use App\Models\RecipeIngredient;
use App\Models\RecipeTemplate;
use App\Models\User;
use App\Services\RekomendasiMenuService;
use Carbon\Carbon;
use Database\Seeders\RecipeSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class UsiaMinResepTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seeder_mengisi_usia_min_dan_tekstur(): void
    {
        $this->seed(RecipeSeeder::class);

        $this->assertSame(0, RecipeTemplate::whereNull('tekstur')->whereIn('nama', ['Bubur lele bayam', 'Soto Lamongan + Jeruk'])->count());
        $soto = RecipeTemplate::where('nama', 'Soto Lamongan + Jeruk')->firstOrFail();
        $this->assertSame(12, $soto->usia_min_bulan);
        $this->assertSame('keluarga', $soto->tekstur);
        $this->assertSame(6, RecipeTemplate::where('nama', 'Bubur lele bayam')->value('usia_min_bulan'));
    }

    public function test_menu_hanya_memuat_resep_sesuai_usia_anak(): void
    {
        $service = new RekomendasiMenuService;
        $usiaMin = RecipeTemplate::pluck('usia_min_bulan', 'id');

        foreach ([6.0, 8.9, 9.0, 12.0] as $usia) {
            $child = new Child(['nama_panggilan' => 'Uji', 'jenis_kelamin' => 'L', 'alergi' => [], 'masih_asi' => true]);
            foreach (array_column($service->susunMenu($child, $usia, 'hijau', 0, 50000)['menu'], 'id') as $id) {
                $this->assertLessThanOrEqual($usia, $usiaMin[$id], "resep {$id} muncul untuk usia {$usia}");
            }
        }
    }

    public function test_resep_12_bulan_tidak_dipakai_untuk_anak_10_bulan(): void
    {
        Cache::flush();
        RecipeTemplate::query()->update(['status_validasi' => false]);
        $ayam = Food::where('kode', 'ayam')->firstOrFail();
        for ($i = 1; $i <= 3; $i++) {
            $r = RecipeTemplate::create(['nama' => "Resep Keluarga {$i}", 'langkah' => 'Masak.', 'usia_min_bulan' => 12, 'tekstur' => 'keluarga', 'status_validasi' => true]);
            RecipeIngredient::create(['recipe_id' => $r->id, 'food_id' => $ayam->id, 'gram_dasar_6_8_bulan' => 30]);
        }
        $user = User::factory()->create(['role' => 'ortu']);
        $anak10 = Child::create(['user_id' => $user->id, 'nama_panggilan' => 'A', 'tanggal_lahir' => Carbon::today()->subMonths(10)->toDateString(), 'jenis_kelamin' => 'L', 'masih_asi' => true]);
        $service = new RekomendasiMenuService;

        $this->assertSame([], $service->susunMenu($anak10, 10.0, 'hijau', 0, 50000)['menu']);
        $this->assertSame([], $service->susunRencanaMingguan($anak10, 10.0, 'hijau', 50000)['hari']);

        $this->assertCount(3, $service->susunMenu($anak10, 13.0, 'hijau', 0, 50000)['menu']);
    }
}
