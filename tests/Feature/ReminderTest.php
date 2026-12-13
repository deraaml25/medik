<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Measurement;
use App\Models\Reminder;
use App\Models\User;
use App\Services\ReminderService;
use App\Services\ZScoreService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ReminderTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_command_is_idempotent_and_never_creates_imunisasi_automatically(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-15'));

        $user = User::factory()->create(['role' => 'ortu']);
        $child = Child::create([
            'user_id' => $user->id,
            'nama_panggilan' => 'Budi',
            'tanggal_lahir' => Carbon::today()->subMonths(8)->toDateString(),
            'jenis_kelamin' => 'L',
        ]);

        $this->artisan('gizi:buat-pengingat')->assertSuccessful();
        $countFirst = Reminder::where('child_id', $child->id)->count();

        $this->artisan('gizi:buat-pengingat')->assertSuccessful();
        $countSecond = Reminder::where('child_id', $child->id)->count();

        $this->assertSame($countFirst, $countSecond);
        $this->assertSame(0, Reminder::where('child_id', $child->id)->where('jenis', 'imunisasi_manual')->count());
    }

    public function test_vitamin_a_for_8_month_old_and_13_month_old(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-15'));

        $user = User::factory()->create(['role' => 'ortu']);
        $bayi8 = Child::create([
            'user_id' => $user->id,
            'nama_panggilan' => 'Bayi8',
            'tanggal_lahir' => Carbon::today()->subMonths(8)->toDateString(),
            'jenis_kelamin' => 'L',
        ]);
        $anak13 = Child::create([
            'user_id' => $user->id,
            'nama_panggilan' => 'Anak13',
            'tanggal_lahir' => Carbon::today()->subMonths(13)->toDateString(),
            'jenis_kelamin' => 'P',
        ]);

        $service = new ReminderService(new ZScoreService);
        $service->hasilkanUntukAnak($bayi8);
        $service->hasilkanUntukAnak($anak13);

        $vit8 = Reminder::where('child_id', $bayi8->id)->where('jenis', 'vitamin_a')->get();
        $this->assertCount(1, $vit8);
        $this->assertStringContainsString('kapsul biru', strtolower($vit8->first()->catatan));

        // Setelah selesai, jangan buat lagi di tahun yang sama (saat masih < 12 bulan)
        $vit8->first()->update(['selesai_pada' => now()]);
        Carbon::setTestNow(Carbon::parse('2026-02-15'));
        $service->hasilkanUntukAnak($bayi8);
        $this->assertCount(1, Reminder::where('child_id', $bayi8->id)->where('jenis', 'vitamin_a')->get());

        // Anak 13 bulan mendapat Februari dan Agustus (kapsul merah)
        $vit13 = Reminder::where('child_id', $anak13->id)->where('jenis', 'vitamin_a')->get();
        $this->assertCount(2, $vit13);
        $this->assertStringContainsString('kapsul merah', strtolower($vit13->first()->catatan));
    }

    public function test_ukur_ulang_appears_after_46_days_and_not_after_44_days(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-15'));

        $user = User::factory()->create(['role' => 'ortu']);
        $child44 = Child::create([
            'user_id' => $user->id,
            'nama_panggilan' => 'Anak44',
            'tanggal_lahir' => Carbon::today()->subMonths(10)->toDateString(),
            'jenis_kelamin' => 'L',
        ]);
        Measurement::create([
            'child_id' => $child44->id,
            'tanggal' => Carbon::today()->subDays(44)->toDateString(),
            'bb' => 8.5,
            'tb' => 72.0,
            'cara_ukur' => 'berbaring',
        ]);

        $child46 = Child::create([
            'user_id' => $user->id,
            'nama_panggilan' => 'Anak46',
            'tanggal_lahir' => Carbon::today()->subMonths(10)->toDateString(),
            'jenis_kelamin' => 'P',
        ]);
        Measurement::create([
            'child_id' => $child46->id,
            'tanggal' => Carbon::today()->subDays(46)->toDateString(),
            'bb' => 8.5,
            'tb' => 72.0,
            'cara_ukur' => 'berbaring',
        ]);

        $service = new ReminderService(new ZScoreService);
        $service->hasilkanUntukAnak($child44);
        $service->hasilkanUntukAnak($child46);

        $this->assertSame(0, Reminder::where('child_id', $child44->id)->where('jenis', 'ukur_ulang')->count());
        $this->assertSame(1, Reminder::where('child_id', $child46->id)->where('jenis', 'ukur_ulang')->count());
    }

    public function test_idor_protection_on_reminder_actions(): void
    {
        $userA = User::factory()->create(['role' => 'ortu']);
        $userB = User::factory()->create(['role' => 'ortu']);

        $childB = Child::create([
            'user_id' => $userB->id,
            'nama_panggilan' => 'AnakB',
            'tanggal_lahir' => Carbon::today()->subMonths(10)->toDateString(),
            'jenis_kelamin' => 'L',
        ]);

        $remB = Reminder::create([
            'child_id' => $childB->id,
            'jenis' => 'timbang',
            'jatuh_tempo' => Carbon::today()->toDateString(),
        ]);

        $this->actingAs($userA)->post(route('reminders.selesai', $remB->id))->assertForbidden();
        $this->actingAs($userA)->post(route('reminders.tunda', $remB->id))->assertForbidden();
    }

    public function test_tunda_bergeser_ke_tanggal_kosong_bila_bentrok_unique(): void
    {
        $user = User::factory()->create(['role' => 'ortu']);
        $child = Child::create([
            'user_id' => $user->id,
            'nama_panggilan' => 'AnakTunda',
            'tanggal_lahir' => Carbon::today()->subMonths(10)->toDateString(),
            'jenis_kelamin' => 'L',
        ]);
        $hariIni = Carbon::today();
        $buat = fn (Carbon $tgl, string $catatan) => Reminder::create([
            'child_id' => $child->id,
            'jenis' => 'imunisasi_manual',
            'jatuh_tempo' => $tgl->toDateString(),
            'catatan' => $catatan,
        ]);

        $asal = $buat($hariIni->copy(), 'asal');
        $buat($hariIni->copy()->addDays(7), 'bentrok 7');
        $buat($hariIni->copy()->addDays(8), 'bentrok 8');

        $this->actingAs($user)->post(route('reminders.tunda', $asal->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame($hariIni->copy()->addDays(9)->toDateString(), $asal->fresh()->jatuh_tempo->toDateString());
        $this->assertSame(3, Reminder::where('child_id', $child->id)->count());
    }

    public function test_tunda_tanpa_bentrok_tetap_tujuh_hari(): void
    {
        $user = User::factory()->create(['role' => 'ortu']);
        $child = Child::create([
            'user_id' => $user->id,
            'nama_panggilan' => 'AnakTunda',
            'tanggal_lahir' => Carbon::today()->subMonths(10)->toDateString(),
            'jenis_kelamin' => 'L',
        ]);
        $rem = Reminder::create([
            'child_id' => $child->id,
            'jenis' => 'timbang',
            'jatuh_tempo' => Carbon::today()->toDateString(),
        ]);

        $this->actingAs($user)->post(route('reminders.tunda', $rem->id))->assertRedirect();

        $this->assertSame(Carbon::today()->addDays(7)->toDateString(), $rem->fresh()->jatuh_tempo->toDateString());
    }
}
