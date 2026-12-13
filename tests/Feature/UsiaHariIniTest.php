<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\Child;
use App\Models\Measurement;
use App\Models\NutritionStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UsiaHariIniTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function buatOrtuDanAnak(string $tanggalLahir, string $jenisKelamin = 'L'): array
    {
        $ortu = User::create([
            'name' => 'Ortu Uji 02',
            'email' => 'ortu_uji_02_'.uniqid().'@suapsehat.id',
            'password' => Hash::make('rahasia123'),
            'role' => 'ortu',
            'consent_at' => now(),
        ]);

        $child = Child::create([
            'user_id' => $ortu->id,
            'nama_panggilan' => 'Anak Uji Waktu',
            'tanggal_lahir' => $tanggalLahir,
            'jenis_kelamin' => $jenisKelamin,
            'alergi' => [],
        ]);

        Budget::create([
            'child_id' => $child->id,
            'nominal_harian' => 25000,
            'wilayah' => 'nasional',
        ]);

        return [$ortu, $child];
    }

    /**
     * Tekstur dan faktor porsi mengikuti usia anak HARI INI saat melewati batas 9 dan 12 bulan,
     * walaupun tanggal pengukuran terakhir tidak berubah.
     */
    public function test_tekstur_dan_faktor_porsi_berubah_mengikuti_usia_hari_ini(): void
    {
        Carbon::setTestNow('2025-08-15');

        [$ortu, $child] = $this->buatOrtuDanAnak('2025-01-01', 'L');
        $ukur = Measurement::create([
            'child_id' => $child->id,
            'tanggal' => '2025-08-01',
            'bb' => 8.3,
            'tb' => 69.2,
            'cara_ukur' => 'berbaring',
        ]);
        NutritionStatus::create([
            'measurement_id' => $ukur->id,
            'z_bbu' => 0.0,
            'z_tbu' => 0.0,
            'z_bbtb' => 0.0,
            'kategori' => 'Gizi baik, Normal, Normal',
            'level' => 'hijau',
        ]);

        $this->actingAs($ortu);

        // Usia ~7.4 bulan -> Halus, faktor 1x
        $res7 = $this->get('/resep');
        $res7->assertStatus(200);
        $res7->assertSee('Halus');
        $res7->assertSee('faktor 1&times;', false);

        // Dashboard menampilkan usia hari ini dan tanggal pengukuran terakhir
        $dash7 = $this->get('/dashboard');
        $dash7->assertStatus(200);
        $dash7->assertSee('Usia 7 bulan');
        $dash7->assertSee('Status berdasarkan pengukuran tanggal 01/08/2025');

        // Maju ke 2025-10-15 -> usia ~9.4 bulan (melewati batas 9 bulan tanpa pengukuran baru)
        Carbon::setTestNow('2025-10-15');
        $res9 = $this->get('/resep');
        $res9->assertStatus(200);
        $res9->assertSee('Lumat kasar');
        $res9->assertSee('faktor 1.5&times;', false);

        $dash9 = $this->get('/dashboard');
        $dash9->assertStatus(200);
        $dash9->assertSee('Usia 9 bulan');
        $dash9->assertSee('Status berdasarkan pengukuran tanggal 01/08/2025');

        // Maju ke 2026-01-15 -> usia ~12.4 bulan (melewati batas 12 bulan tanpa pengukuran baru)
        Carbon::setTestNow('2026-01-15');
        $res12 = $this->get('/resep');
        $res12->assertStatus(200);
        $res12->assertSee('Cincang kecil');
        $res12->assertSee('faktor 2.2&times;', false);
    }

    /**
     * Banner data pengukuran basi muncul saat > 45 hari (46 hari) dan tidak muncul pada 44 hari.
     */
    public function test_banner_basi_muncul_pada_46_hari_dan_tidak_muncul_pada_44_hari(): void
    {
        Carbon::setTestNow('2026-02-14'); // 44 hari setelah 2026-01-01

        [$ortu, $child] = $this->buatOrtuDanAnak('2025-05-01', 'P');
        $ukur = Measurement::create([
            'child_id' => $child->id,
            'tanggal' => '2026-01-01',
            'bb' => 8.5,
            'tb' => 70.0,
            'cara_ukur' => 'berbaring',
        ]);
        NutritionStatus::create([
            'measurement_id' => $ukur->id,
            'z_bbu' => 0.1,
            'z_tbu' => 0.0,
            'z_bbtb' => 0.1,
            'kategori' => 'Gizi baik, Normal, Normal',
            'level' => 'hijau',
        ]);

        $this->actingAs($ortu);

        // 44 hari -> belum basi
        $resResep44 = $this->get('/resep');
        $resResep44->assertStatus(200);
        $resResep44->assertDontSee('Data pengukuran sudah lama');

        $resDash44 = $this->get('/dashboard');
        $resDash44->assertStatus(200);
        $resDash44->assertDontSee('Data pengukuran sudah lama');

        // 46 hari -> muncul banner basi, tetapi menu tetap tampil
        Carbon::setTestNow('2026-02-16');

        $resResep46 = $this->get('/resep');
        $resResep46->assertStatus(200);
        $resResep46->assertSee('Data pengukuran sudah lama (46 hari). Ukur ulang di Posyandu agar status dan rekomendasi akurat.');
        $resResep46->assertSee('Buka Halaman Resep Hari Ini');

        $resDash46 = $this->get('/dashboard');
        $resDash46->assertStatus(200);
        $resDash46->assertSee('Data pengukuran sudah lama (46 hari). Ukur ulang di Posyandu agar status dan rekomendasi akurat.');
    }

    /**
     * Dua pengukuran berjarak 2 hari dengan BB sama TIDAK memicu status kuning.
     */
    public function test_dua_pengukuran_berjarak_2_hari_bb_sama_tidak_memicu_kuning(): void
    {
        Carbon::setTestNow('2026-03-03');
        [$ortu, $child] = $this->buatOrtuDanAnak('2025-05-01', 'L');

        $m1 = Measurement::create([
            'child_id' => $child->id,
            'tanggal' => '2026-03-01',
            'bb' => 9.0,
            'tb' => 73.0,
            'cara_ukur' => 'berbaring',
        ]);
        NutritionStatus::create([
            'measurement_id' => $m1->id,
            'z_bbu' => -0.2,
            'z_tbu' => -0.1,
            'z_bbtb' => -0.1,
            'kategori' => 'Gizi baik, Normal, Normal',
            'level' => 'hijau',
        ]);

        $this->actingAs($ortu);
        $response = $this->post('/pengukuran', [
            'child_id' => $child->id,
            'tanggal' => '2026-03-03',
            'bb' => 9.0,
            'tb' => 73.0,
            'cara_ukur' => 'berbaring',
        ]);

        $response->assertRedirect('/dashboard');
        $m2 = $child->measurements()->whereDate('tanggal', '2026-03-03')->firstOrFail();
        $this->assertEquals('hijau', $m2->nutritionStatus->level);
    }

    /**
     * Dua pengukuran berjarak 30 hari dengan BB sama atau turun memicu status kuning.
     */
    public function test_dua_pengukuran_berjarak_30_hari_bb_sama_atau_turun_memicu_kuning(): void
    {
        Carbon::setTestNow('2026-03-31');
        [$ortu, $child] = $this->buatOrtuDanAnak('2025-05-01', 'L');

        Measurement::create([
            'child_id' => $child->id,
            'tanggal' => '2026-03-01',
            'bb' => 9.0,
            'tb' => 73.0,
            'cara_ukur' => 'berbaring',
        ]);

        $this->actingAs($ortu);

        // BB sama setelah 30 hari -> kuning
        $this->post('/pengukuran', [
            'child_id' => $child->id,
            'tanggal' => '2026-03-31',
            'bb' => 9.0,
            'tb' => 73.5,
            'cara_ukur' => 'berbaring',
        ])->assertRedirect('/dashboard');

        $mSama = $child->measurements()->whereDate('tanggal', '2026-03-31')->firstOrFail();
        $this->assertEquals('kuning', $mSama->nutritionStatus->level);

        // Uji BB turun setelah 30 hari -> kuning
        $mSama->delete();
        $this->post('/pengukuran', [
            'child_id' => $child->id,
            'tanggal' => '2026-03-31',
            'bb' => 8.7,
            'tb' => 73.5,
            'cara_ukur' => 'berbaring',
        ])->assertRedirect('/dashboard');

        $mTurun = $child->measurements()->whereDate('tanggal', '2026-03-31')->firstOrFail();
        $this->assertEquals('kuning', $mTurun->nutritionStatus->level);
    }

    /**
     * Dua pengukuran berjarak 30 hari dengan BB naik tidak memicu kuning.
     */
    public function test_dua_pengukuran_berjarak_30_hari_bb_naik_tidak_memicu_kuning(): void
    {
        Carbon::setTestNow('2026-03-31');
        [$ortu, $child] = $this->buatOrtuDanAnak('2025-05-01', 'L');

        Measurement::create([
            'child_id' => $child->id,
            'tanggal' => '2026-03-01',
            'bb' => 9.0,
            'tb' => 73.0,
            'cara_ukur' => 'berbaring',
        ]);

        $this->actingAs($ortu);
        $this->post('/pengukuran', [
            'child_id' => $child->id,
            'tanggal' => '2026-03-31',
            'bb' => 9.4,
            'tb' => 73.5,
            'cara_ukur' => 'berbaring',
        ])->assertRedirect('/dashboard');

        $mNaik = $child->measurements()->whereDate('tanggal', '2026-03-31')->firstOrFail();
        $this->assertEquals('hijau', $mNaik->nutritionStatus->level);
    }
}
