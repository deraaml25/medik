<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\NutritionStatus;
use App\Models\User;
use App\Services\NutrisiService;
use App\Services\RekomendasiMenuService;
use App\Services\ZScoreService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SuapSehatTest extends TestCase
{
    use DatabaseTransactions;

    protected ZScoreService $zScoreService;

    protected NutrisiService $nutrisiService;

    protected RekomendasiMenuService $menuService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->zScoreService = app(ZScoreService::class);
        $this->nutrisiService = app(NutrisiService::class);
        $this->menuService = app(RekomendasiMenuService::class);
    }

    /**
     * Uji rumus perhitungan usia bulan: (tanggal ukur - tanggal lahir) / 30.4375 hari.
     */
    public function test_perhitungan_usia_bulan(): void
    {
        $lahir = '2024-01-01';
        $ukur = '2024-07-02'; // ~183 hari / 30.4375 = ~6.01 bulan
        $usia = $this->zScoreService->hitungUsiaBulan($lahir, $ukur);

        $this->assertGreaterThanOrEqual(6.0, $usia);
        $this->assertLessThan(6.1, $usia);
    }

    /**
     * Uji perhitungan Z-Score LMS resmi WHO:
     * Untuk bayi laki-laki lahir (0 bulan), M=3.3464, L=0.3487, S=0.14602.
     * Jika BB = 3.3464 kg, maka Z harus persis 0.
     */
    public function test_zscore_median_tepat_nol(): void
    {
        $z = $this->zScoreService->hitungZScore(3.3464, 0.3487, 3.3464, 0.14602);
        $this->assertEquals(0.0, round($z, 2));
    }

    /**
     * Uji klasifikasi status gizi berdasarkan Permenkes No. 2 Tahun 2020.
     */
    public function test_klasifikasi_permenkes_2020(): void
    {
        // TB/U
        $this->assertEquals('Sangat pendek', $this->nutrisiService->klasifikasiTbu(-3.5));
        $this->assertEquals('Pendek', $this->nutrisiService->klasifikasiTbu(-2.5));
        $this->assertEquals('Normal', $this->nutrisiService->klasifikasiTbu(0.0));
        $this->assertEquals('Tinggi', $this->nutrisiService->klasifikasiTbu(3.2));

        // BB/U
        $this->assertEquals('BB sangat kurang', $this->nutrisiService->klasifikasiBbu(-3.2));
        $this->assertEquals('BB kurang', $this->nutrisiService->klasifikasiBbu(-2.2));
        $this->assertEquals('Normal', $this->nutrisiService->klasifikasiBbu(0.5));
        $this->assertEquals('Risiko BB lebih', $this->nutrisiService->klasifikasiBbu(1.5));

        // BB/TB
        $this->assertEquals('Gizi buruk', $this->nutrisiService->klasifikasiBbtb(-3.1));
        $this->assertEquals('Gizi kurang', $this->nutrisiService->klasifikasiBbtb(-2.4));
        $this->assertEquals('Gizi baik', $this->nutrisiService->klasifikasiBbtb(-0.5));
        $this->assertEquals('Berisiko gizi lebih', $this->nutrisiService->klasifikasiBbtb(1.3));
        $this->assertEquals('Gizi lebih', $this->nutrisiService->klasifikasiBbtb(2.3));
        $this->assertEquals('Obesitas', $this->nutrisiService->klasifikasiBbtb(3.4));
    }

    /**
     * Uji level peringatan terburuk:
     * - Merah jika ada z < -3
     * - Kuning jika ada z < -2, BB/TB > 2, atau berat badan tidak naik
     */
    public function test_level_peringatan(): void
    {
        // Merah
        $this->assertEquals('merah', $this->nutrisiService->tentukanLevel(-3.2, -1.0, 0.0));
        // Kuning karena stunting sedang
        $this->assertEquals('kuning', $this->nutrisiService->tentukanLevel(0.0, -2.3, 0.0));
        // Kuning karena BB tidak naik
        $this->assertEquals('kuning', $this->nutrisiService->tentukanLevel(0.0, 0.0, 0.0, true));
        // Hijau jika normal
        $this->assertEquals('hijau', $this->nutrisiService->tentukanLevel(0.0, 0.0, 0.0, false));
    }

    /**
     * Uji aturan keselamatan: anak usia < 6 bulan tidak boleh diberi resep MP-ASI.
     */
    public function test_aturan_keselamatan_usia_di_bawah_6_bulan(): void
    {
        $child = new Child([
            'nama_panggilan' => 'Bayi ASI',
            'tanggal_lahir' => now()->subMonths(3),
            'jenis_kelamin' => 'L',
        ]);

        $hasil = $this->menuService->susunMenu($child, 3.0, 'hijau');
        $this->assertFalse($hasil['bisa_mpasi']);
        $this->assertStringContainsString('ASI eksklusif', $hasil['pesan']);
    }

    /**
     * Uji aturan menu status kuning/merah: minimal 2 sajian hewani.
     */
    public function test_aturan_status_kuning_merah_minimal_2_hewani(): void
    {
        $child = Child::first() ?? Child::create([
            'user_id' => User::where('role', 'ortu')->first()->id,
            'nama_panggilan' => 'Anak Uji',
            'tanggal_lahir' => now()->subMonths(10),
            'jenis_kelamin' => 'P',
        ]);

        $hasil = $this->menuService->susunMenu($child, 10.0, 'merah');
        $this->assertTrue($hasil['bisa_mpasi']);
        $this->assertEquals(2, $hasil['minimal_hewani']);

        $jumlahHewani = 0;
        foreach ($hasil['menu'] as $m) {
            if ($m['hewani']) {
                $jumlahHewani++;
            }
        }
        $this->assertGreaterThanOrEqual(2, $jumlahHewani);
    }

    /**
     * Uji penolakan bahan alergen anak dari rekomendasi menu.
     */
    public function test_resep_mengecualikan_alergen(): void
    {
        $child = new Child([
            'nama_panggilan' => 'Alergi Ikan',
            'tanggal_lahir' => now()->subMonths(8),
            'jenis_kelamin' => 'L',
            'alergi' => ['ikan'],
        ]);

        $hasil = $this->menuService->susunMenu($child, 8.0, 'hijau');
        foreach ($hasil['menu'] as $m) {
            foreach ($m['bahan'] as $b) {
                $this->assertStringNotContainsStringIgnoringCase('lele', $b['nama']);
            }
        }
    }

    /**
     * Uji otorisasi: orang tua tidak dapat mengakses halaman admin.
     */
    public function test_middleware_role_dan_keamanan(): void
    {
        $ortu = User::where('role', 'ortu')->first();
        $this->actingAs($ortu);

        $response = $this->get('/admin/dashboard');
        $response->assertStatus(403);

        $responseOrtu = $this->get('/dashboard');
        $responseOrtu->assertStatus(200);
    }

    /**
     * Uji anggaran sangat kecil (mis. Rp 250) tidak diblokir dan memicu pesan ramah,
     * serta menghasilkan data URT dan estimasi belanja warung.
     */
    public function test_anggaran_sangat_kecil_dan_belanja_warung(): void
    {
        $child = new Child([
            'nama_panggilan' => 'Anak Budget Kecil',
            'tanggal_lahir' => now()->subMonths(10),
            'jenis_kelamin' => 'P',
        ]);

        $hasil = $this->menuService->susunMenu($child, 10.0, 'hijau', 0, 250);

        $this->assertTrue($hasil['bisa_mpasi']);
        $this->assertTrue($hasil['anggaran_terlalu_kecil']);
        $this->assertFalse($hasil['masuk_anggaran']);
        $this->assertGreaterThan(250, $hasil['anggaran_minimum']);
        $this->assertNotEmpty($hasil['belanja_warung']['items']);
        $this->assertGreaterThan(0, $hasil['belanja_warung']['total_belanja_warung']);
        $this->assertNotEmpty($hasil['menu'][0]['bahan'][0]['urt']);
    }

    /**
     * Uji endpoint ubah anggaran menerima nominal kecil (Rp 250 & Rp 1000).
     */
    public function test_update_anggaran_nominal_kecil(): void
    {
        $ortu = User::where('role', 'ortu')->first();
        $child = $ortu->children()->first();
        $created = false;
        if (! $child) {
            $child = Child::create([
                'user_id' => $ortu->id,
                'nama_panggilan' => 'Budi',
                'tanggal_lahir' => now()->subMonths(10),
                'jenis_kelamin' => 'L',
            ]);
            $created = true;
        }

        $oldNominal = $child->budget ? $child->budget->nominal_harian : 25000;

        $this->actingAs($ortu);
        $response = $this->post('/anggaran', [
            'child_id' => $child->id,
            'nominal_harian' => 250,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('budgets', [
            'child_id' => $child->id,
            'nominal_harian' => 250,
        ]);

        if ($created) {
            $child->delete();
        } else {
            // Kembalikan nilai budget sebelumnya agar tidak mengubah data user
            $this->post('/anggaran', [
                'child_id' => $child->id,
                'nominal_harian' => $oldNominal,
            ]);
        }
    }

    /**
     * Uji halaman /resep menyembunyikan buku resep saat anggaran di bawah minimum.
     */
    public function test_halaman_resep_sembunyikan_menu_saat_anggaran_kurang(): void
    {
        $ortu = User::where('role', 'ortu')->first();
        $child = $ortu->children()->first();
        $created = false;
        if (! $child) {
            $child = Child::create([
                'user_id' => $ortu->id,
                'nama_panggilan' => 'Anak Uji View',
                'tanggal_lahir' => now()->subMonths(10),
                'jenis_kelamin' => 'L',
            ]);
            $ms = $child->measurements()->create([
                'tanggal' => now()->format('Y-m-d'),
                'bb' => 8.5,
                'tb' => 72.0,
                'cara_ukur' => 'berbaring',
            ]);
            NutritionStatus::create([
                'measurement_id' => $ms->id,
                'z_bbu' => 0.0,
                'z_tbu' => 0.0,
                'z_bbtb' => 0.0,
                'kategori' => 'Gizi baik, Normal, Normal',
                'level' => 'hijau',
            ]);
            $created = true;
        }

        $this->actingAs($ortu);
        $response = $this->get('/resep?anggaran=500');

        $response->assertStatus(200);
        $response->assertSee('Mohon maaf, tidak ada kombinasi menu MP-ASI untuk anggaran Rp 500 per hari.');
        $response->assertDontSee('Belanja di Warung Hari Ini');
        $response->assertDontSee('Buka Halaman Resep Hari Ini');

        if ($created) {
            $child->delete();
        }
    }

    /**
     * Uji anggaran lebih besar (mis. Rp 25.000) memilih menu kategori premium yang lebih kaya,
     * sementara anggaran Rp 5.000 tetap memilih menu hemat.
     */
    public function test_anggaran_tinggi_memilih_menu_lebih_mahal_dan_sesuai_budget(): void
    {
        $child = new Child([
            'nama_panggilan' => 'Anak Uji Budget',
            'tanggal_lahir' => now()->subMonths(10),
            'jenis_kelamin' => 'P',
            'alergi' => [],
        ]);

        $hemat = $this->menuService->susunMenu($child, 10.0, 'hijau', 0, 5000);
        $premium = $this->menuService->susunMenu($child, 10.0, 'hijau', 0, 25000);

        $this->assertTrue($hemat['masuk_anggaran']);
        $this->assertTrue($premium['masuk_anggaran']);
        $this->assertLessThanOrEqual(5000, $hemat['total_biaya']);
        $this->assertLessThanOrEqual(25000, $premium['total_biaya']);
        $this->assertGreaterThan($hemat['total_biaya'], $premium['total_biaya']);
    }
}
