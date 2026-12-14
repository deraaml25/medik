<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Child;
use App\Models\Food;
use App\Models\FoodLog;
use App\Models\Materi;
use App\Models\RecipeIngredient;
use App\Models\RecipeTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminKontenTest extends TestCase
{
    use DatabaseTransactions;

    public function test_ortu_ditolak_mengakses_rute_admin_konten(): void
    {
        $ortu = User::factory()->create(['role' => 'ortu']);

        $this->actingAs($ortu)->get(route('admin.resep.index'))->assertForbidden();
        $this->actingAs($ortu)->get(route('admin.materi.index'))->assertForbidden();
        $this->actingAs($ortu)->post(route('admin.resep.store'), [])->assertForbidden();
        $this->actingAs($ortu)->post(route('admin.materi.store'), [])->assertForbidden();
    }

    public function test_admin_buat_resep_default_belum_tervalidasi_dan_validasi_gram(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $food = Food::create([
            'kode' => 'BRS01',
            'nama' => 'Beras Putih',
            'energi' => 130,
            'protein' => 2.7,
            'zat_besi' => 0.2,
            'seng' => 0.5,
            'kelompok_pangan' => 'pokok',
            'kelompok_who' => 'pokok_umbi',
        ]);

        // Gram <= 0 ditolak
        $this->actingAs($admin)->post(route('admin.resep.store'), [
            'nama' => 'Bubur Beras',
            'langkah' => 'Masak hingga lumat.',
            'usia_min_bulan' => 6,
            'tekstur' => 'lumat',
            'bahan' => [
                ['food_id' => $food->id, 'gram' => 0, 'urt' => '2 sdm'],
            ],
        ])->assertSessionHasErrors('bahan.0.gram');

        // Data valid -> tersimpan dengan status_validasi = false + AuditLog
        $this->actingAs($admin)->post(route('admin.resep.store'), [
            'nama' => 'Bubur Beras',
            'langkah' => 'Masak hingga lumat.',
            'usia_min_bulan' => 6,
            'tekstur' => 'lumat',
            'bahan' => [
                ['food_id' => $food->id, 'gram' => 50, 'urt' => '2 sdm'],
            ],
        ])->assertRedirect(route('admin.resep.index'));

        $resep = RecipeTemplate::where('nama', 'Bubur Beras')->first();
        $this->assertNotNull($resep);
        $this->assertFalse((bool) $resep->status_validasi);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'aksi' => 'buat_resep',
            'objek' => 'RecipeTemplate:'.$resep->id,
        ]);
    }

    public function test_edit_resep_atau_materi_tervalidasi_mengembalikan_status_validasi_ke_false(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $food = Food::create([
            'kode' => 'TLR01',
            'nama' => 'Telur Ayam',
            'energi' => 155,
            'protein' => 12.6,
            'zat_besi' => 1.8,
            'seng' => 1.3,
            'kelompok_pangan' => 'hewani',
            'kelompok_who' => 'telur',
        ]);

        $resep = RecipeTemplate::create([
            'nama' => 'Tim Telur',
            'langkah' => 'Kukus matang.',
            'usia_min_bulan' => 6,
            'tekstur' => 'lumat',
            'status_validasi' => true,
        ]);
        RecipeIngredient::create([
            'recipe_id' => $resep->id,
            'food_id' => $food->id,
            'gram_dasar_6_8_bulan' => 30,
            'urt' => '1/2 butir',
        ]);

        $this->actingAs($admin)->put(route('admin.resep.update', $resep), [
            'nama' => 'Tim Telur Halus',
            'langkah' => 'Kukus hingga matang sempurna.',
            'usia_min_bulan' => 6,
            'tekstur' => 'lumat',
            'bahan' => [
                ['food_id' => $food->id, 'gram' => 35, 'urt' => '1/2 butir'],
            ],
        ])->assertRedirect(route('admin.resep.index'));

        $resep->refresh();
        $this->assertFalse((bool) $resep->status_validasi);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'aksi' => 'ubah_resep',
            'objek' => 'RecipeTemplate:'.$resep->id,
        ]);

        // Uji materi
        $materi = Materi::create([
            'judul' => 'Panduan Awal MPASI',
            'slug' => 'panduan-awal-mpasi',
            'ringkasan' => 'Ringkasan awal.',
            'isi' => 'Isi awal.',
            'kategori' => 'MPASI',
            'usia_min_bulan' => 6,
            'sumber_nama' => 'Kemenkes',
            'status_validasi' => true,
            'divalidasi_oleh' => $admin->id,
            'divalidasi_pada' => now(),
        ]);

        $this->actingAs($admin)->put(route('admin.materi.update', $materi), [
            'judul' => 'Panduan Awal MPASI Diperbarui',
            'ringkasan' => 'Ringkasan diperbarui.',
            'isi' => 'Isi diperbarui.',
            'kategori' => 'MPASI',
            'usia_min_bulan' => 6,
            'sumber_nama' => 'Kemenkes',
        ])->assertRedirect(route('admin.materi.index'));

        $materi->refresh();
        $this->assertFalse((bool) $materi->status_validasi);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'aksi' => 'ubah_materi',
            'objek' => 'Materi:'.$materi->id,
        ]);
    }

    public function test_admin_validasi_materi_mencatat_validator_dan_audit_log(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $materi = Materi::create([
            'judul' => 'Keamanan Telur',
            'slug' => 'keamanan-telur',
            'ringkasan' => 'Telur harus matang.',
            'isi' => 'Masak telur hingga matang sempurna.',
            'kategori' => 'Keamanan Makan',
            'usia_min_bulan' => 6,
            'sumber_nama' => 'IDAI',
            'status_validasi' => false,
        ]);

        $this->actingAs($admin)->post(route('admin.validasi.materi', $materi), [
            'aksi' => 'validasi',
        ])->assertRedirect();

        $materi->refresh();
        $this->assertTrue((bool) $materi->status_validasi);
        $this->assertSame($admin->id, $materi->divalidasi_oleh);
        $this->assertNotNull($materi->divalidasi_pada);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'aksi' => 'validasi_materi',
            'objek' => 'Materi:'.$materi->id,
        ]);
    }

    public function test_hapus_resep_yang_dipakai_food_log_ditolak(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $ortu = User::factory()->create(['role' => 'ortu']);
        $child = Child::create([
            'user_id' => $ortu->id,
            'nama_panggilan' => 'Budi',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => now()->subMonths(8)->toDateString(),
            'masih_asi' => true,
        ]);
        $resep = RecipeTemplate::create([
            'nama' => 'Bubur Dipakai',
            'langkah' => 'Masak.',
            'usia_min_bulan' => 6,
            'tekstur' => 'lumat',
            'status_validasi' => true,
        ]);

        FoodLog::create([
            'child_id' => $child->id,
            'tanggal' => now()->toDateString(),
            'waktu_makan' => 'pagi',
            'recipe_id' => $resep->id,
            'porsi_habis' => 'habis',
        ]);

        $this->actingAs($admin)->delete(route('admin.resep.destroy', $resep))
            ->assertSessionHasErrors('resep');

        $this->assertDatabaseHas('recipe_templates', ['id' => $resep->id]);
    }
}
