<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Food;
use App\Models\User;
use App\Support\Gizi;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FondasiGiziTest extends TestCase
{
    use DatabaseTransactions;

    public function test_target_energi_mpasi_respects_exact_age_boundaries(): void
    {
        $this->assertNull(Gizi::targetEnergiMpasi(5.99));
        $this->assertSame(200, Gizi::targetEnergiMpasi(6));
        $this->assertSame(200, Gizi::targetEnergiMpasi(8.99));
        $this->assertSame(300, Gizi::targetEnergiMpasi(9));
        $this->assertSame(300, Gizi::targetEnergiMpasi(11.99));
        $this->assertSame(550, Gizi::targetEnergiMpasi(12));
        $this->assertSame(550, Gizi::targetEnergiMpasi(23.99));
        $this->assertNull(Gizi::targetEnergiMpasi(24));
    }

    public function test_akg_dan_kelompok_label_berfungsi(): void
    {
        $this->assertNull(Gizi::akgUntuk(5.5));
        $this->assertSame(800, Gizi::akgUntuk(6)['energi_kkal']);
        $this->assertSame(1350, Gizi::akgUntuk(12)['energi_kkal']);
        $this->assertNull(Gizi::akgUntuk(24));

        $this->assertSame('Telur', Gizi::kelompokLabel('telur'));
    }

    public function test_masih_asi_saved_and_validated_on_child_profile(): void
    {
        $user = User::factory()->create(['role' => 'ortu']);

        $response = $this->actingAs($user)->post('/anak', [
            'nama_panggilan' => 'Budi',
            'tanggal_lahir' => Carbon::today()->subMonths(9)->toDateString(),
            'jenis_kelamin' => 'L',
            'masih_asi' => '0',
        ]);

        $response->assertRedirect();
        $child = Child::where('user_id', $user->id)->firstOrFail();
        $this->assertFalse($child->masih_asi);

        $badResponse = $this->actingAs($user)->post('/anak', [
            'nama_panggilan' => 'Budi',
            'tanggal_lahir' => Carbon::today()->subMonths(9)->toDateString(),
            'jenis_kelamin' => 'L',
            'masih_asi' => 'bukan-boolean',
        ]);

        $badResponse->assertSessionHasErrors('masih_asi');
    }

    public function test_periksa_data_command_detects_ingredients_without_kelompok_who(): void
    {
        $this->artisan('gizi:periksa-data')
            ->expectsOutputToContain('Semua bahan kunci memiliki kelompok_who.')
            ->assertExitCode(0);

        Food::create([
            'kode' => 'uji_tanpa_kelompok',
            'nama' => 'Bahan Uji Tanpa Kelompok',
            'kelompok_pangan' => 'Sayuran',
            'hewani' => false,
            'bukan_kelompok' => false,
            'kelompok_who' => null,
            'energi' => 25.0,
            'protein' => 1.0,
            'zat_besi' => 0.5,
            'seng' => 0.2,
        ]);

        $this->artisan('gizi:periksa-data')
            ->expectsOutputToContain('Bahan tanpa kelompok_who (perlu verifikasi):')
            ->assertExitCode(1);
    }
}
