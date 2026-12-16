<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Materi;
use App\Models\Measurement;
use App\Models\NutritionStatus;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DashboardRekomendasiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_dashboard_shows_age_matched_recommendations_and_hides_when_empty(): void
    {
        $user = User::factory()->create(['role' => 'ortu']);
        $child = Child::create([
            'user_id' => $user->id,
            'nama_panggilan' => 'BayiD4',
            'tanggal_lahir' => Carbon::today()->subMonths(4)->toDateString(),
            'jenis_kelamin' => 'L',
        ]);
        $m = Measurement::create([
            'child_id' => $child->id,
            'tanggal' => Carbon::today()->subDays(2)->toDateString(),
            'bb' => 6.8,
            'tb' => 63.5,
            'cara_ukur' => 'berbaring',
        ]);
        NutritionStatus::create([
            'measurement_id' => $m->id,
            'z_bbu' => 0,
            'z_tbu' => 0,
            'z_bbtb' => 0,
            'kategori' => 'Normal',
            'level' => 'hijau',
            'tipe' => [],
        ]);

        // Pastikan tidak ada materi pra-seed yang mengganggu pengujian kondisi kosong
        Materi::query()->delete();

        // Untuk < 6 bulan tanpa materi tervalidasi, blok rekomendasi tersembunyi
        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Untuk usia 4 bulan');

        // Tambah materi tervalidasi untuk usia 0-12 bulan
        Materi::create([
            'judul' => 'Materi ASI Bayi 4 Bulan',
            'slug' => 'materi-asi-bayi-4-bulan',
            'ringkasan' => 'Ringkasan ASI.',
            'isi' => 'Isi ASI.',
            'kategori' => 'ASI',
            'usia_min_bulan' => 0,
            'usia_maks_bulan' => 12,
            'sumber_nama' => 'IDAI',
            'status_validasi' => true,
            'dipublikasikan_pada' => now()->subMinute(),
        ]);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Untuk usia 4 bulan')
            ->assertSee('Materi ASI Bayi 4 Bulan');
    }
}
