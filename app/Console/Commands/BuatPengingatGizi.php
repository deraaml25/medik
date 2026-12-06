<?php

namespace App\Console\Commands;

use App\Models\Child;
use App\Services\ReminderService;
use Illuminate\Console\Command;

class BuatPengingatGizi extends Command
{
    protected $signature = 'gizi:buat-pengingat';

    protected $description = 'Buat pengingat otomatis harian (ukur_ulang, timbang, vitamin_a) secara idempotent.';

    public function handle(ReminderService $reminderService): int
    {
        $jumlah = 0;
        Child::with('latestMeasurement')->chunkById(100, function ($children) use ($reminderService, &$jumlah): void {
            foreach ($children as $child) {
                $reminderService->hasilkanUntukAnak($child);
                $jumlah++;
            }
        });

        $this->info("Pengingat diperiksa untuk {$jumlah} anak.");

        return self::SUCCESS;
    }
}
