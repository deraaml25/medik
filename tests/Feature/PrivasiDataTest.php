<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\FoodLog;
use App\Models\Measurement;
use App\Models\NutritionStatus;
use App\Models\Reminder;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PrivasiDataTest extends TestCase
{
    use DatabaseTransactions;

    public function test_user_can_export_csv_and_pdf_only_for_own_child(): void
    {
        $userA = User::factory()->create(['role' => 'ortu']);
        $userB = User::factory()->create(['role' => 'ortu']);

        $childA = Child::create([
            'user_id' => $userA->id,
            'nama_panggilan' => 'AnakEkspor',
            'tanggal_lahir' => Carbon::today()->subMonths(10)->toDateString(),
            'jenis_kelamin' => 'L',
        ]);
        $m = Measurement::create(['child_id' => $childA->id, 'tanggal' => Carbon::today()->toDateString(), 'bb' => 8.5, 'tb' => 72.0, 'cara_ukur' => 'berbaring']);
        NutritionStatus::create(['measurement_id' => $m->id, 'z_bbu' => 0, 'z_tbu' => 0, 'z_bbtb' => 0, 'kategori' => 'Normal', 'level' => 'hijau', 'tipe' => []]);
        FoodLog::create(['child_id' => $childA->id, 'tanggal' => Carbon::today()->toDateString(), 'waktu_makan' => 'pagi', 'deskripsi_bebas' => 'Bubur Ayam', 'porsi_habis' => 'habis']);
        Reminder::create(['child_id' => $childA->id, 'jenis' => 'timbang', 'jatuh_tempo' => Carbon::today()->toDateString()]);

        $childB = Child::create([
            'user_id' => $userB->id,
            'nama_panggilan' => 'RahasiaB',
            'tanggal_lahir' => Carbon::today()->subMonths(10)->toDateString(),
            'jenis_kelamin' => 'P',
        ]);

        // IDOR
        $this->actingAs($userA)->get(route('privasi.ekspor-csv', $childB->id))->assertForbidden();
        $this->actingAs($userA)->get(route('privasi.ekspor-pdf', $childB->id))->assertForbidden();

        // Ekspor CSV
        $csvRes = $this->actingAs($userA)->get(route('privasi.ekspor-csv', $childA->id));
        $csvRes->assertOk();
        $csvContent = $csvRes->streamedContent();
        $this->assertStringContainsString('AnakEkspor', $csvContent);
        $this->assertStringContainsString('Bubur Ayam', $csvContent);
        $this->assertStringNotContainsString('RahasiaB', $csvContent);

        // Ekspor PDF
        $pdfRes = $this->actingAs($userA)->get(route('privasi.ekspor-pdf', $childA->id));
        $pdfRes->assertOk();
        $this->assertStringStartsWith('%PDF-1.4', $pdfRes->getContent());

        // AuditLog tercatat
        $this->assertDatabaseHas('audit_logs', ['user_id' => $userA->id, 'aksi' => 'ekspor_csv_anak']);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $userA->id, 'aksi' => 'ekspor_pdf_anak']);
    }

    public function test_user_can_delete_account_with_password_confirmation(): void
    {
        $user = User::factory()->create(['role' => 'ortu', 'password' => bcrypt('Rahasia12345')]);
        $child = Child::create([
            'user_id' => $user->id,
            'nama_panggilan' => 'AnakHapus',
            'tanggal_lahir' => Carbon::today()->subMonths(8)->toDateString(),
            'jenis_kelamin' => 'L',
        ]);

        // Password salah ditolak
        $this->actingAs($user)->delete(route('privasi.hapus-akun'), ['password' => 'Salah12345'])
            ->assertSessionHasErrors('password');
        $this->assertDatabaseHas('users', ['id' => $user->id]);

        // Password benar menghapus akun dan data anak
        $this->actingAs($user)->delete(route('privasi.hapus-akun'), ['password' => 'Rahasia12345'])
            ->assertRedirect('/');

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('children', ['id' => $child->id]);
    }
}
