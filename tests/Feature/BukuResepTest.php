<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Measurement;
use App\Models\NutritionStatus;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class BukuResepTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function createChildWithMeasurement(
        User $user,
        string $namaPanggilan,
        int $usiaBulan,
        int $hariSejakUkur = 5,
        string $level = 'hijau',
        float $zBbu = 0.0,
        float $zTbu = 0.0,
        float $zBbtb = 0.0,
        array $alergi = [],
    ): Child {
        $child = Child::create([
            'user_id' => $user->id,
            'nama_panggilan' => $namaPanggilan,
            'tanggal_lahir' => Carbon::today()->subMonths($usiaBulan)->toDateString(),
            'jenis_kelamin' => 'L',
            'anggaran_harian' => 25000,
            'alergi' => $alergi,
        ]);

        $measurement = Measurement::create([
            'child_id' => $child->id,
            'tanggal' => Carbon::today()->subDays($hariSejakUkur)->toDateString(),
            'bb' => 8.5,
            'tb' => 72.0,
            'cara_ukur' => 'berbaring',
        ]);

        NutritionStatus::create([
            'measurement_id' => $measurement->id,
            'z_bbu' => $zBbu,
            'z_tbu' => $zTbu,
            'z_bbtb' => $zBbtb,
            'kategori_bbu' => $level === 'merah' ? 'Berat badan sangat kurang' : 'Normal',
            'kategori_tbu' => 'Normal',
            'kategori_bbtb' => $level === 'merah' ? 'Gizi buruk' : 'Gizi baik',
            'level' => $level,
            'perlu_verifikasi' => false,
        ]);

        return $child;
    }

    public function test_buku_resep_route_redirects_permanently_to_resep(): void
    {
        $user = User::factory()->create(['role' => 'ortu']);

        $response = $this->actingAs($user)->get('/buku-resep');

        $response->assertStatus(301);
        $response->assertRedirect('/resep');
    }

    public function test_resep_page_renders_book_panel_without_buku_resep_nav_link(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-15'));

        $user = User::factory()->create(['role' => 'ortu']);
        $this->createChildWithMeasurement($user, 'Budi', 10);

        $response = $this->actingAs($user)->get('/resep');

        $response->assertOk();
        $response->assertSee('Resep MPASI');
        $response->assertSee('Buka Halaman Resep Hari Ini');
        $response->assertSee('resepFlipBook');
        $response->assertSee('Belanja di Warung Hari Ini');
        $response->assertDontSee('>Buku Resep<', false);
    }

    public function test_allergen_recipes_are_excluded_from_resep_book(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-15'));

        $user = User::factory()->create(['role' => 'ortu']);
        $this->createChildWithMeasurement($user, 'Sari', 10, alergi: ['ikan']);

        $response = $this->actingAs($user)->get('/resep');

        $response->assertOk();
        $content = strtolower($response->getContent());
        $this->assertStringNotContainsString('bubur lele', $content);
        $this->assertStringNotContainsString('ikan kembung', $content);
        $this->assertStringNotContainsString('ikan mujair', $content);
        $this->assertStringNotContainsString('ikan tenggiri', $content);
    }

    public function test_rujukan_mode_shows_warning_without_healing_claim(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-15'));

        $user = User::factory()->create(['role' => 'ortu']);
        $this->createChildWithMeasurement($user, 'Dika', 11, level: 'merah', zBbu: -3.5, zTbu: -1.0, zBbtb: -3.2);

        $response = $this->actingAs($user)->get('/resep');

        $response->assertOk();
        $response->assertSee('Status gizi anak memerlukan pemeriksaan tenaga kesehatan.');
        $response->assertDontSee('menyembuhkan');
    }

    public function test_under_six_months_child_does_not_show_book_panel(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-15'));

        $user = User::factory()->create(['role' => 'ortu']);
        $this->createChildWithMeasurement($user, 'Bayi', 4);

        $response = $this->actingAs($user)->get('/resep');

        $response->assertOk();
        $response->assertSee('ASI eksklusif');
        $response->assertDontSee('resepFlipBook');
    }
}
