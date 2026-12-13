<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Measurement;
use App\Models\NutritionStatus;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use DatabaseTransactions;

    /** @param array<int, array{0: int, 1: string}> $riwayat [hari lalu, level] */
    private function buatAnakDenganRiwayat(User $user, array $riwayat): Child
    {
        $child = Child::create([
            'user_id' => $user->id,
            'nama_panggilan' => 'AnakUji',
            'tanggal_lahir' => Carbon::today()->subMonths(10)->toDateString(),
            'jenis_kelamin' => 'L',
            'masih_asi' => true,
        ]);

        foreach ($riwayat as [$hariLalu, $level]) {
            $m = Measurement::create([
                'child_id' => $child->id,
                'tanggal' => Carbon::today()->subDays($hariLalu)->toDateString(),
                'bb' => 8.5,
                'tb' => 72.0,
                'cara_ukur' => 'berbaring',
            ]);
            NutritionStatus::create([
                'measurement_id' => $m->id,
                'z_bbu' => 0.0,
                'z_tbu' => 0.0,
                'z_bbtb' => 0.0,
                'kategori_bbu' => 'Normal',
                'kategori_tbu' => 'Normal',
                'kategori_bbtb' => 'Gizi baik',
                'level' => $level,
                'perlu_verifikasi' => false,
            ]);
        }

        return $child;
    }

    public function test_sebaran_level_memakai_pengukuran_terakhir_tiap_anak(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $awal = $this->actingAs($admin)->get(route('admin.dashboard'))->viewData('sebaranStatus');

        $ortu = User::factory()->create(['role' => 'ortu']);
        // Anak A: dulu merah, kini hijau. Pengukuran lama tidak boleh ikut dihitung.
        $this->buatAnakDenganRiwayat($ortu, [[60, 'merah'], [30, 'kuning'], [2, 'hijau']]);
        // Anak B: hanya satu pengukuran kuning.
        $this->buatAnakDenganRiwayat($ortu, [[5, 'kuning']]);
        // Anak C: belum pernah diukur.
        $this->buatAnakDenganRiwayat($ortu, []);

        $akhir = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->viewData('sebaranStatus');

        $this->assertSame($awal['hijau'] + 1, $akhir['hijau']);
        $this->assertSame($awal['kuning'] + 1, $akhir['kuning']);
        $this->assertSame($awal['merah'], $akhir['merah']);
    }
}
