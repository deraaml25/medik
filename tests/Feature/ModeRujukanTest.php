<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\Child;
use App\Models\Measurement;
use App\Models\NutritionStatus;
use App\Models\User;
use App\Services\NutrisiService;
use App\Services\RekomendasiMenuService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ModeRujukanTest extends TestCase
{
    use DatabaseTransactions;

    protected RekomendasiMenuService $menuService;

    protected NutrisiService $nutrisiService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->menuService = app(RekomendasiMenuService::class);
        $this->nutrisiService = app(NutrisiService::class);
    }

    protected function buatOrtuDenganPengukuran(
        int $usiaBulan,
        string $level,
        float $zBbu,
        float $zTbu,
        float $zBbtb
    ): array {
        $ortu = User::create([
            'name' => 'Ortu Rujukan Uji',
            'email' => 'ortu_rujukan_'.uniqid().'@suapsehat.id',
            'password' => Hash::make('rahasia123'),
            'role' => 'ortu',
            'consent_at' => now(),
        ]);

        $child = Child::create([
            'user_id' => $ortu->id,
            'nama_panggilan' => 'Anak Uji Rujukan',
            'tanggal_lahir' => now()->subMonths($usiaBulan)->format('Y-m-d'),
            'jenis_kelamin' => 'L',
            'alergi' => [],
        ]);

        Budget::create([
            'child_id' => $child->id,
            'nominal_harian' => 25000,
            'wilayah' => 'nasional',
        ]);

        $measurement = Measurement::create([
            'child_id' => $child->id,
            'tanggal' => now()->format('Y-m-d'),
            'bb' => 8.0,
            'tb' => 70.0,
            'cara_ukur' => 'berbaring',
        ]);

        NutritionStatus::create([
            'measurement_id' => $measurement->id,
            'z_bbu' => $zBbu,
            'z_tbu' => $zTbu,
            'z_bbtb' => $zBbtb,
            'kategori' => 'Status Uji',
            'level' => $level,
        ]);

        return [$ortu, $child];
    }

    /**
     * Level merah menghasilkan mode 'rujukan', teks peringatan rujukan muncul di /resep dan /dashboard,
     * dan menu berada di dalam elemen <details> tertutup bersama daftar belanja warung.
     */
    public function test_level_merah_mode_rujukan_peringatan_dan_details_muncul(): void
    {
        [$ortu, $child] = $this->buatOrtuDenganPengukuran(10, 'merah', -3.2, -1.5, -3.4);

        $hasil = $this->menuService->susunMenu($child, 10.0, 'merah');
        $this->assertEquals('rujukan', $hasil['mode']);

        $this->actingAs($ortu);

        $res = $this->get('/resep');
        $res->assertStatus(200);
        $res->assertSee('Status gizi anak memerlukan pemeriksaan tenaga kesehatan. Segera ke puskesmas atau Posyandu; tanyakan layanan gizi/PMT.');
        $res->assertDontSee('<details', false);
        $res->assertDontSee('Menu pendukung sementara (bukan pengganti penanganan tenaga kesehatan)');
        $res->assertDontSee('Belanja di Warung Hari Ini');
        $res->assertDontSee('membantu kejar tumbuh');
        $res->assertDontSee('menyembuhkan');
        $res->assertDontSee('memperbaiki status gizi');

        $dash = $this->get('/dashboard');
        $dash->assertStatus(200);
        $dash->assertSee('Status gizi anak memerlukan pemeriksaan tenaga kesehatan. Segera ke puskesmas atau Posyandu; tanyakan layanan gizi/PMT.');
    }

    /**
     * Level kuning dan hijau menghasilkan mode 'rumahan' dan tidak menampilkan teks rujukan.
     */
    public function test_level_kuning_dan_hijau_mode_rumahan_tanpa_teks_rujukan(): void
    {
        [$ortuKuning, $childKuning] = $this->buatOrtuDenganPengukuran(10, 'kuning', -2.3, -1.0, -1.5);
        $hasilKuning = $this->menuService->susunMenu($childKuning, 10.0, 'kuning');
        $this->assertEquals('rumahan', $hasilKuning['mode']);

        $this->actingAs($ortuKuning);
        $resKuning = $this->get('/resep');
        $resKuning->assertStatus(200);
        $resKuning->assertDontSee('Status gizi anak memerlukan pemeriksaan tenaga kesehatan');
        $resKuning->assertDontSee('Menu pendukung sementara (bukan pengganti penanganan tenaga kesehatan)');

        [$ortuHijau, $childHijau] = $this->buatOrtuDenganPengukuran(10, 'hijau', 0.0, 0.0, 0.0);
        $hasilHijau = $this->menuService->susunMenu($childHijau, 10.0, 'hijau');
        $this->assertEquals('rumahan', $hasilHijau['mode']);

        $this->actingAs($ortuHijau);
        $resHijau = $this->get('/resep');
        $resHijau->assertStatus(200);
        $resHijau->assertDontSee('Status gizi anak memerlukan pemeriksaan tenaga kesehatan');
        $resHijau->assertDontSee('Menu pendukung sementara (bukan pengganti penanganan tenaga kesehatan)');
    }

    /**
     * Level merah hanya karena TB/U < -3 menampilkan alasan "Sangat pendek" dan TIDAK memuat "Gizi buruk".
     */
    public function test_merah_hanya_karena_tbu_alasan_sangat_pendek_bukan_gizi_buruk(): void
    {
        $alasan = $this->nutrisiService->alasanMerah(-1.5, -3.4, 0.2);
        $this->assertContains('Sangat pendek (TB/U sangat rendah)', $alasan);
        $this->assertNotContains('Gizi buruk (BB/TB sangat rendah)', $alasan);

        [$ortu] = $this->buatOrtuDenganPengukuran(10, 'merah', -1.5, -3.4, 0.2);
        $this->actingAs($ortu);

        $res = $this->get('/resep');
        $res->assertStatus(200);
        $res->assertSee('Sangat pendek (TB/U sangat rendah)');
        $res->assertDontSee('Gizi buruk');
    }

    /**
     * Level merah karena BB/TB < -3 menampilkan alasan "Gizi buruk".
     */
    public function test_merah_karena_bbtb_memuat_alasan_gizi_buruk(): void
    {
        $alasan = $this->nutrisiService->alasanMerah(-1.8, -1.0, -3.3);
        $this->assertContains('Gizi buruk (BB/TB sangat rendah)', $alasan);

        [$ortu] = $this->buatOrtuDenganPengukuran(10, 'merah', -1.8, -1.0, -3.3);
        $this->actingAs($ortu);

        $res = $this->get('/resep');
        $res->assertStatus(200);
        $res->assertSee('Gizi buruk (BB/TB sangat rendah)');
    }

    /**
     * Anak usia < 6 bulan berlevel merah tetap bisa_mpasi=false, mode 'rujukan',
     * serta tetap menampilkan pesan ASI eksklusif dan peringatan rujukan.
     */
    public function test_anak_di_bawah_6_bulan_level_merah_mode_rujukan_dan_asi_eksklusif(): void
    {
        [$ortu, $child] = $this->buatOrtuDenganPengukuran(3, 'merah', -3.1, -1.2, -3.2);

        $hasil = $this->menuService->susunMenu($child, 3.0, 'merah');
        $this->assertFalse($hasil['bisa_mpasi']);
        $this->assertEquals('rujukan', $hasil['mode']);
        $this->assertStringContainsString('ASI eksklusif', $hasil['pesan']);

        $this->actingAs($ortu);
        $res = $this->get('/resep');
        $res->assertStatus(200);
        $res->assertSee('Status gizi anak memerlukan pemeriksaan tenaga kesehatan. Segera ke puskesmas atau Posyandu; tanyakan layanan gizi/PMT.');
        $res->assertSee('ASI eksklusif');
        $res->assertDontSee('<details', false);
    }
}
