<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Measurement;
use App\Models\NutritionStatus;
use App\Models\Reminder;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MultiAnakTest extends TestCase
{
    use DatabaseTransactions;

    public function test_user_with_two_children_switches_active_child_across_dashboard_resep_and_reminders(): void
    {
        $user = User::factory()->create(['role' => 'ortu']);

        $anak1 = Child::create([
            'user_id' => $user->id,
            'nama_panggilan' => 'BudiPertama',
            'tanggal_lahir' => Carbon::today()->subMonths(9)->toDateString(),
            'jenis_kelamin' => 'L',
        ]);
        $m1 = Measurement::create(['child_id' => $anak1->id, 'tanggal' => Carbon::today()->toDateString(), 'bb' => 8.8, 'tb' => 72.0, 'cara_ukur' => 'berbaring']);
        NutritionStatus::create(['measurement_id' => $m1->id, 'z_bbu' => 0, 'z_tbu' => 0, 'z_bbtb' => 0, 'kategori' => 'Normal', 'level' => 'hijau', 'tipe' => []]);
        Reminder::create(['child_id' => $anak1->id, 'jenis' => 'timbang', 'jatuh_tempo' => Carbon::today()->toDateString(), 'catatan' => 'Pengingat BudiPertama']);

        $anak2 = Child::create([
            'user_id' => $user->id,
            'nama_panggilan' => 'SariKedua',
            'tanggal_lahir' => Carbon::today()->subMonths(14)->toDateString(),
            'jenis_kelamin' => 'P',
        ]);
        $m2 = Measurement::create(['child_id' => $anak2->id, 'tanggal' => Carbon::today()->toDateString(), 'bb' => 9.8, 'tb' => 78.0, 'cara_ukur' => 'berdiri']);
        NutritionStatus::create(['measurement_id' => $m2->id, 'z_bbu' => 0, 'z_tbu' => 0, 'z_bbtb' => 0, 'kategori' => 'Normal', 'level' => 'hijau', 'tipe' => []]);
        Reminder::create(['child_id' => $anak2->id, 'jenis' => 'timbang', 'jatuh_tempo' => Carbon::today()->toDateString(), 'catatan' => 'Pengingat SariKedua']);

        // Default anak pertama
        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('BudiPertama');

        // Ganti ke anak kedua
        $this->actingAs($user)->post(route('anak.pilih'), ['child_id' => $anak2->id])->assertRedirect();

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('<h1>SariKedua</h1>', false)
            ->assertSee('data-t="g"', false);

        $this->actingAs($user)->get('/anak')
            ->assertOk()
            ->assertSee('SariKedua');

        $this->actingAs($user)->get('/resep')
            ->assertOk()
            ->assertSee('SariKedua');
    }

    public function test_idor_and_max_children_limit(): void
    {
        $userA = User::factory()->create(['role' => 'ortu']);
        $userB = User::factory()->create(['role' => 'ortu']);

        $anakB = Child::create([
            'user_id' => $userB->id,
            'nama_panggilan' => 'AnakB',
            'tanggal_lahir' => Carbon::today()->subMonths(9)->toDateString(),
            'jenis_kelamin' => 'L',
        ]);

        // User A tidak boleh memilih anak milik User B
        $this->actingAs($userA)->post(route('anak.pilih'), ['child_id' => $anakB->id])->assertForbidden();

        // Batas maksimal 5 anak per akun
        for ($i = 1; $i <= 5; $i++) {
            Child::create([
                'user_id' => $userA->id,
                'nama_panggilan' => "Anak{$i}",
                'tanggal_lahir' => Carbon::today()->subMonths(8)->toDateString(),
                'jenis_kelamin' => 'L',
            ]);
        }

        $this->actingAs($userA)->post('/anak', [
            'nama_panggilan' => 'AnakKeEnam',
            'tanggal_lahir' => Carbon::today()->subMonths(6)->toDateString(),
            'jenis_kelamin' => 'P',
            'tambah_baru' => '1',
        ])->assertSessionHasErrors('nama_panggilan');
    }
}
