<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

class JadwalTest extends TestCase
{
    public function test_buat_pengingat_dijadwalkan_tepat_sekali(): void
    {
        $jadwal = collect(app(Schedule::class)->events())
            ->filter(fn ($e) => str_contains((string) $e->command, 'gizi:buat-pengingat'));

        $this->assertCount(1, $jadwal);
        $this->assertSame('0 0 * * *', $jadwal->first()->expression);
    }
}
