<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\RecipeTemplate;
use App\Models\ResepFavorit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ResepFavoritTest extends TestCase
{
    use DatabaseTransactions;

    public function test_favorite_is_idempotent_protected_by_policy_and_exported(): void
    {
        $userA = User::factory()->create(['role' => 'ortu']);
        $userB = User::factory()->create(['role' => 'ortu']);

        $childA = Child::create([
            'user_id' => $userA->id,
            'nama_panggilan' => 'AnakA',
            'tanggal_lahir' => Carbon::today()->subMonths(10)->toDateString(),
            'jenis_kelamin' => 'L',
        ]);
        $childB = Child::create([
            'user_id' => $userB->id,
            'nama_panggilan' => 'AnakB',
            'tanggal_lahir' => Carbon::today()->subMonths(10)->toDateString(),
            'jenis_kelamin' => 'P',
        ]);

        $resep = RecipeTemplate::where('status_validasi', true)->firstOrFail();

        // Idempoten: simpan 2 kali tetap 1 baris
        $this->actingAs($userA)->post(route('resep-favorit.store', $resep->id))->assertRedirect();
        $this->actingAs($userA)->post(route('resep-favorit.store', $resep->id))->assertRedirect();
        $this->assertSame(1, ResepFavorit::where('child_id', $childA->id)->where('recipe_id', $resep->id)->count());

        // Tampil di Resep Tersimpan
        $this->actingAs($userA)->get(route('resep-favorit.index'))
            ->assertOk()
            ->assertSee($resep->nama);

        // IDOR: User A tidak bisa memfavoritkan untuk anak User B
        $this->actingAs($userA)->post(route('resep-favorit.store', $resep->id), ['child_id' => $childB->id])
            ->assertForbidden();

        // Ekspor CSV memuat resep_favorit
        $csv = $this->actingAs($userA)->get(route('privasi.ekspor-csv', $childA->id))->streamedContent();
        $this->assertStringContainsString('resep_favorit', $csv);
        $this->assertStringContainsString($resep->nama, $csv);

        // Cascade delete saat anak dihapus
        $childId = $childA->id;
        $childA->delete();
        $this->assertSame(0, ResepFavorit::where('child_id', $childId)->count());
    }
}
