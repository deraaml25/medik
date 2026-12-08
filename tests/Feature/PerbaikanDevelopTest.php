<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Budget;
use App\Models\Child;
use App\Models\Measurement;
use App\Models\NutritionStatus;
use App\Models\PanduanMpasi;
use App\Models\User;
use App\Services\NutrisiService;
use App\Services\RekomendasiMenuService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PerbaikanDevelopTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_dashboard_menampilkan_pesan_kuning_lebih_dan_satu_kartu_pengingat(): void
    {
        $user = User::factory()->create(['role' => 'ortu']);
        $child = Child::create([
            'user_id' => $user->id,
            'nama_panggilan' => 'Bima',
            'tanggal_lahir' => Carbon::today()->subMonths(10)->toDateString(),
            'jenis_kelamin' => 'L',
            'alergi' => [],
        ]);
        Budget::create([
            'child_id' => $child->id,
            'nominal_harian' => 25000,
            'wilayah' => 'nasional',
        ]);
        $ms = Measurement::create([
            'child_id' => $child->id,
            'tanggal' => Carbon::today()->subDays(2)->toDateString(),
            'bb' => 11.5,
            'tb' => 72.0,
            'cara_ukur' => 'berbaring',
        ]);
        NutritionStatus::create([
            'measurement_id' => $ms->id,
            'z_bbu' => 1.5,
            'z_tbu' => 0.0,
            'z_bbtb' => 2.4,
            'kategori' => 'Gizi lebih, Normal, Risiko BB lebih',
            'level' => 'kuning',
            'tipe' => ['lebih'],
        ]);

        $res = $this->actingAs($user)->get('/dashboard');

        $res->assertOk();
        $res->assertSee('Jangan mengurangi makan anak tanpa saran tenaga kesehatan');
        $this->assertSame(1, substr_count($res->getContent(), 'id="rem_tgl"'));
    }

    public function test_validasi_panduan_menyimpan_detail_audit_log(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $panduan = PanduanMpasi::create([
            'kategori' => 'keamanan_bumbu',
            'usia_min_bulan' => 6,
            'usia_maks_bulan' => 23,
            'judul' => 'Panduan Uji Audit',
            'isi' => 'Isi panduan uji.',
            'referensi_id' => 'R5',
            'perlu_verifikasi' => false,
            'status_validasi' => false,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.validasi.panduan', $panduan->id))
            ->assertRedirect();

        $log = AuditLog::where('aksi', 'validasi_panduan_mpasi')
            ->where('objek', 'panduan_mpasi:'.$panduan->id)
            ->first();

        $this->assertNotNull($log);
        $this->assertNotNull($log->detail);
        $this->assertStringContainsString('Panduan Uji Audit', $log->detail);
        $this->assertNotNull($log->waktu);
    }

    public function test_alasan_merah_mencakup_obesitas(): void
    {
        $service = app(NutrisiService::class);
        $alasan = $service->alasanMerah(2.0, 0.0, 3.4);

        $this->assertContains('Obesitas (BB/TB berada di atas +3 SD)', $alasan);
    }

    public function test_rotasi_negatif_tidak_menyebabkan_error_500(): void
    {
        $user = User::factory()->create(['role' => 'ortu']);
        $child = Child::create([
            'user_id' => $user->id,
            'nama_panggilan' => 'Raka',
            'tanggal_lahir' => Carbon::today()->subMonths(10)->toDateString(),
            'jenis_kelamin' => 'L',
            'alergi' => [],
        ]);
        Budget::create([
            'child_id' => $child->id,
            'nominal_harian' => 25000,
            'wilayah' => 'nasional',
        ]);
        $ms = Measurement::create([
            'child_id' => $child->id,
            'tanggal' => Carbon::today()->subDays(2)->toDateString(),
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

        $this->actingAs($user)->get('/resep?rotasi=-3')->assertOk();
    }

    public function test_cache_rencana_mingguan_berubah_saat_alergi_diperbarui(): void
    {
        Cache::flush();
        $user = User::factory()->create(['role' => 'ortu']);
        $child = Child::create([
            'user_id' => $user->id,
            'nama_panggilan' => 'Dina',
            'tanggal_lahir' => Carbon::today()->subMonths(10)->toDateString(),
            'jenis_kelamin' => 'P',
            'alergi' => [],
        ]);

        $service = new RekomendasiMenuService;
        $planSebelum = $service->susunRencanaMingguan($child, 10.0, 'hijau', 30000);
        $this->assertTrue($planSebelum['tersedia']);

        $child->alergi = ['ikan', 'telur'];
        $planSesudah = $service->susunRencanaMingguan($child, 10.0, 'hijau', 30000);
        $this->assertTrue($planSesudah['tersedia']);

        foreach ($planSesudah['hari'] as $hari) {
            foreach ($hari['menu'] as $menu) {
                $nama = strtolower($menu['nama']);
                $this->assertStringNotContainsString('ikan', $nama);
                $this->assertStringNotContainsString('lele', $nama);
            }
        }
    }

    public function test_halaman_register_menampilkan_ikon_mata_tombol_kembali_dan_redirect_bila_sudah_login(): void
    {
        $loginRes = $this->get('/');
        $loginRes->assertOk();
        $loginRes->assertSee('hero-login');
        $loginRes->assertSee('auth-bg-orbs');
        $loginRes->assertSee('btn-glow');
        $loginRes->assertSee('data-eye-open', false);
        $loginRes->assertSee('videoEdukasiKemenkes');
        $loginRes->assertSee('X8co_nGAIlY');

        $guestRes = $this->get('/register');
        $guestRes->assertOk();
        $guestRes->assertSee('Kembali ke Masuk');
        $guestRes->assertSee('auth-scene');
        $guestRes->assertSee('data-eye-open', false);
        $guestRes->assertDontSee('>Lihat</button>', false);

        $user = User::factory()->create(['role' => 'ortu']);
        $this->actingAs($user)->get('/register')->assertRedirect('/dashboard');
        $this->actingAs($user)->get('/lupa-password')->assertRedirect('/dashboard');

        foreach (['/dashboard', '/anak', '/resep'] as $path) {
            $pageRes = $this->actingAs($user)->get($path);
            $pageRes->assertOk();
            $pageRes->assertSee('ambient-spotlight');
            $pageRes->assertSee('auth-bg-orbs');
            $pageRes->assertSee('hero-interactive');
        }

        $dashRes = $this->actingAs($user)->get('/dashboard');
        $dashRes->assertSee('videoEdukasiKemenkes');
        $dashRes->assertSee('X8co_nGAIlY');
        $dashRes->assertSee('NU_MDQ2iNYE');
        $dashRes->assertSee('qwc5_I0_gnY');
    }
}
