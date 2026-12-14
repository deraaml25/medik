<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Materi;
use App\Models\MateriTersimpan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MateriTest extends TestCase
{
    use DatabaseTransactions;

    public function test_only_validated_and_published_materi_are_shown_and_filtered(): void
    {
        $user = User::factory()->create(['role' => 'ortu']);
        Child::create([
            'user_id' => $user->id,
            'nama_panggilan' => 'Budi',
            'tanggal_lahir' => Carbon::today()->subMonths(8)->toDateString(),
            'jenis_kelamin' => 'L',
        ]);

        // Materi belum divalidasi (dari seeder atau baru) tidak tampil
        Materi::create([
            'judul' => 'Materi Belum Validasi Uji',
            'slug' => 'materi-belum-validasi-uji',
            'ringkasan' => 'Ringkasan.',
            'isi' => 'Isi.',
            'kategori' => 'ASI',
            'usia_min_bulan' => 0,
            'usia_maks_bulan' => 24,
            'sumber_nama' => 'WHO',
            'status_validasi' => false,
            'dipublikasikan_pada' => now(),
        ]);

        // Materi valid tapi belum dipublikasikan tidak tampil
        Materi::create([
            'judul' => 'Materi Belum Terbit Uji',
            'slug' => 'materi-belum-terbit-uji',
            'ringkasan' => 'Ringkasan.',
            'isi' => 'Isi.',
            'kategori' => 'ASI',
            'usia_min_bulan' => 0,
            'usia_maks_bulan' => 24,
            'sumber_nama' => 'WHO',
            'status_validasi' => true,
            'dipublikasikan_pada' => null,
        ]);

        $valid = Materi::create([
            'judul' => 'Materi MPASI Valid Uji',
            'slug' => 'materi-mpasi-valid-uji',
            'ringkasan' => 'Ringkasan valid.',
            'isi' => "Teks aman.\n\n<script>alert(1)</script>\n\n[Klik](javascript:alert(1))",
            'kategori' => 'MPASI',
            'usia_min_bulan' => 6,
            'usia_maks_bulan' => 12,
            'sumber_nama' => 'Kemenkes',
            'referensi_id' => 'R5',
            'status_validasi' => true,
            'dipublikasikan_pada' => now()->subMinute(),
        ]);

        $this->actingAs($user)->get(route('materi.index'))
            ->assertOk()
            ->assertSee('Materi MPASI Valid Uji')
            ->assertDontSee('Materi Belum Validasi Uji')
            ->assertDontSee('Materi Belum Terbit Uji')
            ->assertSee('Informasi umum, bukan pengganti konsultasi dengan tenaga kesehatan.');

        // Filter kategori
        $this->actingAs($user)->get(route('materi.index', ['kategori' => 'Tidur']))
            ->assertOk()
            ->assertDontSee('Materi MPASI Valid Uji');

        // XSS Markdown stripping & allow_unsafe_links=false
        $detailRes = $this->actingAs($user)->get(route('materi.show', $valid->slug));
        $detailRes->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('javascript:alert', false)
            ->assertSee('Informasi umum, bukan pengganti konsultasi dengan tenaga kesehatan.');
    }

    public function test_save_materi_is_idempotent_policy_protected_and_exported(): void
    {
        $userA = User::factory()->create(['role' => 'ortu']);
        $userB = User::factory()->create(['role' => 'ortu']);

        $childA = Child::create([
            'user_id' => $userA->id,
            'nama_panggilan' => 'AnakA',
            'tanggal_lahir' => Carbon::today()->subMonths(8)->toDateString(),
            'jenis_kelamin' => 'L',
        ]);
        $childB = Child::create([
            'user_id' => $userB->id,
            'nama_panggilan' => 'AnakB',
            'tanggal_lahir' => Carbon::today()->subMonths(8)->toDateString(),
            'jenis_kelamin' => 'P',
        ]);

        $materi = Materi::create([
            'judul' => 'Materi Simpan Uji',
            'slug' => 'materi-simpan-uji',
            'ringkasan' => 'Ringkasan.',
            'isi' => 'Isi aman.',
            'kategori' => 'MPASI',
            'usia_min_bulan' => 6,
            'usia_maks_bulan' => 24,
            'sumber_nama' => 'WHO',
            'status_validasi' => true,
            'dipublikasikan_pada' => now()->subMinute(),
        ]);

        $this->actingAs($userA)->post(route('materi.simpan', $materi->id))->assertRedirect();
        $this->actingAs($userA)->post(route('materi.simpan', $materi->id))->assertRedirect();
        $this->assertSame(1, MateriTersimpan::where('child_id', $childA->id)->where('materi_id', $materi->id)->count());

        $this->actingAs($userA)->get(route('materi.tersimpan'))
            ->assertOk()
            ->assertSee('Materi Simpan Uji');

        // IDOR
        $this->actingAs($userA)->post(route('materi.simpan', $materi->id), ['child_id' => $childB->id])
            ->assertForbidden();

        // Ekspor CSV memuat materi_tersimpan
        $csv = $this->actingAs($userA)->get(route('privasi.ekspor-csv', $childA->id))->streamedContent();
        $this->assertStringContainsString('materi_tersimpan', $csv);
        $this->assertStringContainsString('Materi Simpan Uji', $csv);

        // Cascade delete
        $childId = $childA->id;
        $childA->delete();
        $this->assertSame(0, MateriTersimpan::where('child_id', $childId)->count());
    }
}
