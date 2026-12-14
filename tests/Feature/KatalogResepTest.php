<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Food;
use App\Models\RecipeIngredient;
use App\Models\RecipeTemplate;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class KatalogResepTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_and_admin_cannot_access_katalog_resep(): void
    {
        $this->get('/katalog-resep')->assertRedirect('/');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/katalog-resep')->assertForbidden();
    }

    public function test_katalog_search_by_recipe_and_ingredient_and_wildcard_escape(): void
    {
        $user = User::factory()->create(['role' => 'ortu']);
        Child::create([
            'user_id' => $user->id,
            'nama_panggilan' => 'Budi',
            'tanggal_lahir' => Carbon::today()->subMonths(10)->toDateString(),
            'jenis_kelamin' => 'L',
        ]);

        // Hanya resep tervalidasi yang tampil
        $unvalidated = RecipeTemplate::create([
            'nama' => 'Resep Rahasia Belum Valid',
            'langkah' => 'Masak.',
            'usia_min_bulan' => 6,
            'tekstur' => 'lumat',
            'status_validasi' => false,
        ]);

        $this->actingAs($user)->get('/katalog-resep')
            ->assertOk()
            ->assertDontSee('Resep Rahasia Belum Valid')
            ->assertSee('Informasi umum, bukan pengganti konsultasi dengan tenaga kesehatan.');

        // Pencarian bahan ("lele")
        $this->actingAs($user)->get('/katalog-resep?q=lele')
            ->assertOk()
            ->assertSee('lele');

        // Wildcard LIKE % harus di-escape agar tidak mencocokkan semua resep
        $this->actingAs($user)->get('/katalog-resep?q=%25')
            ->assertOk()
            ->assertSee('Resep Tidak Ditemukan');
    }

    public function test_allergen_hidden_in_list_and_warned_in_detail(): void
    {
        $user = User::factory()->create(['role' => 'ortu']);
        Child::create([
            'user_id' => $user->id,
            'nama_panggilan' => 'Sari',
            'tanggal_lahir' => Carbon::today()->subMonths(10)->toDateString(),
            'jenis_kelamin' => 'P',
            'alergi' => ['telur'],
        ]);

        $telurFood = Food::where('alergen', 'telur')->first();
        $resepTelur = RecipeTemplate::create([
            'nama' => 'Orak Arik Telur Uji',
            'langkah' => 'Masak matang.',
            'usia_min_bulan' => 6,
            'tekstur' => 'lumat',
            'status_validasi' => true,
        ]);
        RecipeIngredient::create([
            'recipe_id' => $resepTelur->id,
            'food_id' => $telurFood->id,
            'gram_dasar_6_8_bulan' => 50,
            'urt' => '1 butir',
        ]);

        // Tersembunyi di daftar
        $this->actingAs($user)->get('/katalog-resep?q=Orak+Arik+Telur+Uji')
            ->assertOk()
            ->assertDontSee('Lihat Detail');

        // Peringatan muncul di halaman detail
        $this->actingAs($user)->get(route('katalog-resep.show', $resepTelur->id))
            ->assertOk()
            ->assertSee('Peringatan Alergen Anak');
    }

    public function test_under_six_months_shows_asi_message_and_age_filter_works(): void
    {
        $user = User::factory()->create(['role' => 'ortu']);
        $child = Child::create([
            'user_id' => $user->id,
            'nama_panggilan' => 'Bayi',
            'tanggal_lahir' => Carbon::today()->subMonths(4)->toDateString(),
            'jenis_kelamin' => 'L',
        ]);

        $this->actingAs($user)->get('/katalog-resep')
            ->assertOk()
            ->assertSee('ASI Eksklusif')
            ->assertDontSee('Lihat Detail');

        // Ubah ke 8 bulan, resep 12 bulan tersembunyi kecuali semua_usia=1
        $child->update(['tanggal_lahir' => Carbon::today()->subMonths(8)->toDateString()]);
        $resep12 = RecipeTemplate::create([
            'nama' => 'Nasi Keluarga 12 Bulan Uji',
            'langkah' => 'Sajikan.',
            'usia_min_bulan' => 12,
            'tekstur' => 'keluarga',
            'status_validasi' => true,
        ]);

        $this->actingAs($user)->get('/katalog-resep?q=Nasi+Keluarga+12+Bulan+Uji')
            ->assertOk()
            ->assertDontSee('Lihat Detail');

        $this->actingAs($user)->get('/katalog-resep?q=Nasi+Keluarga+12+Bulan+Uji&semua_usia=1')
            ->assertOk()
            ->assertSee('Nasi Keluarga 12 Bulan Uji')
            ->assertSee('Belum sesuai usia anak');
    }
}
