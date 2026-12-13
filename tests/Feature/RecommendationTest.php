<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Measurement;
use App\Models\NutritionStatus;
use App\Models\Recommendation;
use App\Models\User;
use App\Services\RekomendasiMenuService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class RecommendationTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function buatOrtuDenganAnak(): array
    {
        Cache::flush();
        $ortu = User::factory()->create(['role' => 'ortu']);
        $child = Child::create([
            'user_id' => $ortu->id,
            'nama_panggilan' => 'Anak Rekomendasi',
            'tanggal_lahir' => Carbon::today()->subMonths(10)->toDateString(),
            'jenis_kelamin' => 'P',
            'masih_asi' => true,
        ]);
        $m = Measurement::create(['child_id' => $child->id, 'tanggal' => Carbon::today()->toDateString(), 'bb' => 8.5, 'tb' => 72.0, 'cara_ukur' => 'berbaring']);
        NutritionStatus::create([
            'measurement_id' => $m->id, 'z_bbu' => 0.0, 'z_tbu' => 0.0, 'z_bbtb' => 0.0,
            'kategori_bbu' => 'Normal', 'kategori_tbu' => 'Normal', 'kategori_bbtb' => 'Gizi baik',
            'level' => 'hijau', 'perlu_verifikasi' => false,
        ]);

        return [$ortu, $child];
    }

    public function test_menu_yang_ditampilkan_disimpan(): void
    {
        [$ortu, $child] = $this->buatOrtuDenganAnak();

        $response = $this->actingAs($ortu)->get('/resep?anggaran=50000')->assertOk();
        $dataResep = $response->viewData('dataResep');

        $rek = Recommendation::where('child_id', $child->id)->sole();
        $this->assertSame(Carbon::today()->toDateString(), $rek->tanggal->toDateString());
        $this->assertSame(array_column($dataResep['menu'], 'id'), array_column($rek->menu, 'recipe_id'));
        $this->assertSame((int) round($dataResep['total_biaya']), $rek->total_biaya);
        $this->assertSame($dataResep['gizi']['skor_keragaman'], $rek->ringkasan_gizi['skor_keragaman']);
        $this->assertArrayHasKey('syarat_gizi_terpenuhi', $rek->ringkasan_gizi);
        $this->assertSame(RekomendasiMenuService::VERSI_ATURAN, $rek->versi_aturan);
        $this->assertArrayHasKey('gram', $rek->menu[0]['bahan'][0]);
    }

    public function test_tampilan_ulang_di_hari_sama_menimpa_bukan_menambah(): void
    {
        [$ortu, $child] = $this->buatOrtuDenganAnak();

        $this->actingAs($ortu)->get('/resep?anggaran=50000')->assertOk();
        $menuKedua = $this->actingAs($ortu)->get('/resep?anggaran=50000&rotasi=1')->viewData('dataResep')['menu'];

        $rek = Recommendation::where('child_id', $child->id)->sole();
        $this->assertSame(array_column($menuKedua, 'id'), array_column($rek->menu, 'recipe_id'));

        $this->travel(1)->days();
        $this->actingAs($ortu)->get('/resep?anggaran=50000')->assertOk();
        $this->assertSame(2, Recommendation::where('child_id', $child->id)->count());
    }

    public function test_menu_tidak_disimpan_bila_tidak_ditampilkan_karena_anggaran_kurang(): void
    {
        [$ortu, $child] = $this->buatOrtuDenganAnak();

        $this->actingAs($ortu)->get('/resep?anggaran=500')->assertOk();

        $this->assertSame(0, Recommendation::where('child_id', $child->id)->count());
    }

    public function test_riwayat_terhapus_saat_anak_dihapus(): void
    {
        [$ortu, $child] = $this->buatOrtuDenganAnak();
        $this->actingAs($ortu)->get('/resep?anggaran=50000')->assertOk();
        $this->assertSame(1, Recommendation::where('child_id', $child->id)->count());

        $child->delete();

        $this->assertSame(0, Recommendation::where('child_id', $child->id)->count());
    }
}
