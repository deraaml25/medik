<?php

namespace Tests\Feature;

use App\Exceptions\ZScoreTidakDapatDihitung;
use App\Models\Child;
use App\Models\Measurement;
use App\Models\User;
use App\Models\WhoLms;
use App\Services\NutrisiService;
use App\Services\ZScoreService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ZScoreEdgeCaseTest extends TestCase
{
    use DatabaseTransactions;

    protected ZScoreService $zScoreService;

    protected NutrisiService $nutrisiService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->zScoreService = app(ZScoreService::class);
        $this->nutrisiService = app(NutrisiService::class);
    }

    protected function buatAnakUji(string $tanggalLahir, string $jenisKelamin = 'L'): array
    {
        $ortu = User::where('role', 'ortu')->firstOrFail();
        $child = Child::create([
            'user_id' => $ortu->id,
            'nama_panggilan' => 'Anak Uji Edge',
            'tanggal_lahir' => $tanggalLahir,
            'jenis_kelamin' => $jenisKelamin,
            'alergi' => [],
        ]);

        return [$ortu, $child];
    }

    /**
     * Input di luar rentang tabel who_lms mengembalikan null di getLmsRow,
     * analisisPengukuran mengembalikan dapat_dihitung => false,
     * dan validasi form menolak TB di luar rentang 45-110 cm.
     */
    public function test_input_di_luar_rentang_tabel_tidak_tersimpan_dan_ada_error(): void
    {
        // WFL hanya mencakup 45..110 cm (toleransi 0.5 cm -> 44.5..110.5)
        $this->assertNull($this->zScoreService->getLmsRow('wfl', 'L', 115.0));
        $this->assertNull($this->zScoreService->getLmsRow('wfl', 'L', 43.5));
        $this->assertNull($this->zScoreService->getLmsRow('wfa', 'P', 26.0));

        // Tepi rentang dalam toleransi 0.5 masih diperbolehkan
        $this->assertNotNull($this->zScoreService->getLmsRow('wfl', 'L', 110.4));

        [$ortu, $child] = $this->buatAnakUji(now()->subMonths(18)->format('Y-m-d'));
        $jumlahAwal = Measurement::count();

        // ZScoreService / NutrisiService menolak nilai di luar rentang LMS
        $hasilLuarRentang = $this->nutrisiService->analisisPengukuran(
            $child->tanggal_lahir->format('Y-m-d'),
            'L',
            now()->format('Y-m-d'),
            15.0,
            115.0,
            null,
            'berbaring'
        );
        $this->assertFalse($hasilLuarRentang['dapat_dihitung']);
        $this->assertNotEmpty($hasilLuarRentang['alasan']);

        // Validasi form MeasurementRequest (45-110 cm) juga menolak TB 115 cm
        $this->actingAs($ortu);
        $response = $this->post('/pengukuran', [
            'child_id' => $child->id,
            'tanggal' => now()->format('Y-m-d'),
            'bb' => 15.0,
            'tb' => 115.0,
            'cara_ukur' => 'berbaring',
        ]);

        $response->assertSessionHasErrors('tb');
        $this->assertEquals($jumlahAwal, Measurement::count());
    }

    /**
     * Baris LMS hilang -> analisis mengembalikan dapat_dihitung => false dan tidak tersimpan.
     */
    public function test_baris_lms_hilang_tidak_tersimpan(): void
    {
        [$ortu, $child] = $this->buatAnakUji(now()->subMonths(10)->format('Y-m-d'), 'L');
        $jumlahAwal = Measurement::count();

        // Hapus sementara baris WFL laki-laki di dalam transaksi uji
        WhoLms::where('indikator', 'wfl')->where('jenis_kelamin', 'L')->delete();

        $hasil = $this->nutrisiService->analisisPengukuran(
            $child->tanggal_lahir->format('Y-m-d'),
            'L',
            now()->format('Y-m-d'),
            9.0,
            73.0
        );

        $this->assertFalse($hasil['dapat_dihitung']);
        $this->assertNotEmpty($hasil['alasan']);

        $this->actingAs($ortu);
        $response = $this->post('/pengukuran', [
            'child_id' => $child->id,
            'tanggal' => now()->format('Y-m-d'),
            'bb' => 9.0,
            'tb' => 73.0,
            'cara_ukur' => 'berbaring',
        ]);

        $response->assertSessionHasErrors('tb');
        $this->assertEquals($jumlahAwal, Measurement::count());
    }

    /**
     * Usia tepat 0 bulan dan tepat 24 bulan dapat dihitung dan disimpan dengan benar.
     */
    public function test_usia_0_bulan_dan_24_bulan_terhitung(): void
    {
        $hariIni = '2026-06-15';
        [$ortu, $bayiBaruLahir] = $this->buatAnakUji($hariIni, 'L');
        [, $balita24Bulan] = $this->buatAnakUji('2024-06-15', 'P');

        // 0 bulan
        $hasil0 = $this->nutrisiService->analisisPengukuran($hariIni, 'L', $hariIni, 3.35, 49.9, null, 'berbaring');
        $this->assertTrue($hasil0['dapat_dihitung']);
        $this->assertEquals(0.0, $hasil0['usia_bulan']);

        // 24 bulan
        $hasil24 = $this->nutrisiService->analisisPengukuran('2024-06-15', 'P', $hariIni, 11.5, 86.4, null, 'berdiri');
        $this->assertTrue($hasil24['dapat_dihitung']);
        $this->assertGreaterThanOrEqual(23.9, $hasil24['usia_bulan']);

        $this->actingAs($ortu);
        $res0 = $this->post('/pengukuran', [
            'child_id' => $bayiBaruLahir->id,
            'tanggal' => $hariIni,
            'bb' => 3.35,
            'tb' => 49.9,
            'cara_ukur' => 'berbaring',
        ]);
        $res0->assertRedirect('/dashboard');
        $res0->assertSessionHasNoErrors();

        $res24 = $this->post('/pengukuran', [
            'child_id' => $balita24Bulan->id,
            'tanggal' => $hariIni,
            'bb' => 11.5,
            'tb' => 86.4,
            'cara_ukur' => 'berdiri',
        ]);
        $res24->assertRedirect('/dashboard');
        $res24->assertSessionHasNoErrors();
    }

    /**
     * Koreksi posisi ukur 0,7 cm WHO terbukti mengubah Z-score TB/U sesuai ekspektasi.
     */
    public function test_koreksi_posisi_ukur_mengubah_z_tbu(): void
    {
        $lahir12 = '2025-06-15';
        $ukur = '2026-06-15'; // ~12 bulan (< 24 bulan)

        $berbaring = $this->nutrisiService->analisisPengukuran($lahir12, 'L', $ukur, 9.6, 75.0, null, 'berbaring');
        $berdiri = $this->nutrisiService->analisisPengukuran($lahir12, 'L', $ukur, 9.6, 75.0, null, 'berdiri');

        $this->assertTrue($berbaring['dapat_dihitung']);
        $this->assertTrue($berdiri['dapat_dihitung']);
        $this->assertEquals(75.0, $berbaring['tb_terkoreksi']);
        $this->assertEquals(75.7, $berdiri['tb_terkoreksi']);
        $this->assertGreaterThan($berbaring['z_tbu'], $berdiri['z_tbu']);

        // Anak >= 24 bulan diukur berbaring -> dikurangi 0.7 cm
        $lahir24 = '2024-06-01'; // > 731 hari ke 2026-06-15 (~24.4 bulan)
        $berdiri24 = $this->nutrisiService->analisisPengukuran($lahir24, 'L', $ukur, 12.2, 87.0, null, 'berdiri');
        $berbaring24 = $this->nutrisiService->analisisPengukuran($lahir24, 'L', $ukur, 12.2, 87.0, null, 'berbaring');

        $this->assertEquals(87.0, $berdiri24['tb_terkoreksi']);
        $this->assertEquals(86.3, $berbaring24['tb_terkoreksi']);
        $this->assertLessThan($berdiri24['z_tbu'], $berbaring24['z_tbu']);
    }

    /**
     * Salah ketik BB 95 kg tertangkap oleh validasi rentang (2-20 kg),
     * sedangkan BB 19 kg pada bayi 6 bulan terkena flag ekstrem perlu_verifikasi.
     */
    public function test_validasi_bb_95kg_dan_flag_ekstrem_bb_19kg_bayi_6_bulan(): void
    {
        [$ortu, $child] = $this->buatAnakUji(now()->subMonths(6)->format('Y-m-d'), 'L');
        $this->actingAs($ortu);
        $jumlahAwal = Measurement::count();

        // 1. Salah ketik BB 95 kg -> ditolak validasi rentang 2-20 kg
        $res95 = $this->post('/pengukuran', [
            'child_id' => $child->id,
            'tanggal' => now()->format('Y-m-d'),
            'bb' => 95.0,
            'tb' => 67.0,
            'cara_ukur' => 'berbaring',
        ]);
        $res95->assertSessionHasErrors('bb');
        $this->assertEquals($jumlahAwal, Measurement::count());

        // 2. BB 19 kg pada bayi 6 bulan (67 cm) -> lolos 2-20 kg, namun kena flag z_bbu > 5 & z_bbtb > 5
        $res19 = $this->post('/pengukuran', [
            'child_id' => $child->id,
            'tanggal' => now()->format('Y-m-d'),
            'bb' => 19.0,
            'tb' => 67.0,
            'cara_ukur' => 'berbaring',
        ]);
        $res19->assertSessionHasErrors('perlu_verifikasi');
        $this->assertEquals($jumlahAwal, Measurement::count());

        // 3. Jika pengguna mencentang konfirmasi "Data sudah benar", tetap tersimpan dengan flag perlu_verifikasi = true
        $resKonfirmasi = $this->post('/pengukuran', [
            'child_id' => $child->id,
            'tanggal' => now()->format('Y-m-d'),
            'bb' => 19.0,
            'tb' => 67.0,
            'cara_ukur' => 'berbaring',
            'konfirmasi_data' => 1,
        ]);
        $resKonfirmasi->assertRedirect('/dashboard');
        $resKonfirmasi->assertSessionHasNoErrors();
        $this->assertEquals($jumlahAwal + 1, Measurement::count());
        $this->assertDatabaseHas('nutrition_statuses', [
            'measurement_id' => Measurement::latest('id')->first()->id,
            'perlu_verifikasi' => 1,
        ]);
    }

    /**
     * Z-score median tepat 0 tetap lolos, sedangkan parameter tidak valid melempar exception khusus.
     */
    public function test_zscore_median_tepat_nol_lolos_dan_input_tidak_valid_melempar_exception(): void
    {
        $z = $this->zScoreService->hitungZScore(3.3464, 0.3487, 3.3464, 0.14602);
        $this->assertEquals(0.0, $z);

        $this->expectException(ZScoreTidakDapatDihitung::class);
        $this->zScoreService->hitungZScore(0.0, 0.3487, 3.3464, 0.14602);
    }
}
