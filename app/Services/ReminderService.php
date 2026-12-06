<?php

namespace App\Services;

use App\Models\Child;
use App\Models\Reminder;
use Carbon\Carbon;

class ReminderService
{
    public function __construct(
        protected ZScoreService $zScoreService
    ) {}

    /**
     * Hasilkan pengingat otomatis untuk satu anak secara idempotent.
     * Tidak pernah membuat imunisasi_manual secara otomatis.
     */
    public function hasilkanUntukAnak(Child $child): void
    {
        $hariIni = Carbon::today();
        if ($child->tanggal_lahir->gt($hariIni)) {
            return;
        }

        $usiaBulan = $this->zScoreService->hitungUsiaBulan(
            $child->tanggal_lahir->format('Y-m-d'),
            $hariIni->format('Y-m-d')
        );

        // 1. ukur_ulang: bila pengukuran terakhir > BATAS_DATA_BASI_HARI (45 hari)
        $latest = $child->latestMeasurement;
        if ($latest) {
            $hariSejakUkur = (int) $latest->tanggal->copy()->startOfDay()->diffInDays($hariIni, false);
            if ($hariSejakUkur > NutrisiService::BATAS_DATA_BASI_HARI) {
                $adaAktif = Reminder::query()
                    ->where('child_id', $child->id)
                    ->where('jenis', 'ukur_ulang')
                    ->whereNull('selesai_pada')
                    ->exists();

                if (! $adaAktif) {
                    Reminder::firstOrCreate(
                        [
                            'child_id' => $child->id,
                            'jenis' => 'ukur_ulang',
                            'jatuh_tempo' => $hariIni->toDateString(),
                        ],
                        [
                            'catatan' => "Data pengukuran sudah {$hariSejakUkur} hari. Ukur ulang di Posyandu/Puskesmas.",
                        ]
                    );
                }
            }
        }

        // 2. timbang: pengingat bulanan Posyandu (default tanggal lahir bulan berjalan)
        // TODO-AHLI-GIZI: konfirmasi jadwal penimbangan resmi dan buat konfigurasi
        $hariLahir = min($child->tanggal_lahir->day, $hariIni->daysInMonth);
        $jatuhTempoTimbang = $hariIni->copy()->day($hariLahir);
        if ($jatuhTempoTimbang->lt($hariIni)) {
            $bulanDepan = $hariIni->copy()->addMonthNoOverflow();
            $jatuhTempoTimbang = $bulanDepan->day(min($child->tanggal_lahir->day, $bulanDepan->daysInMonth));
        }

        Reminder::firstOrCreate(
            [
                'child_id' => $child->id,
                'jenis' => 'timbang',
                'jatuh_tempo' => $jatuhTempoTimbang->toDateString(),
            ],
            [
                'catatan' => 'Jadwal penimbangan bulanan di Posyandu.',
            ]
        );

        // 3. vitamin_a (R7): 6-11 bulan = 1x/tahun (Feb ATAU Agu, kapsul biru); 12+ bulan = Feb DAN Agu (kapsul merah)
        if ($usiaBulan >= 6.0) {
            $tahun = $hariIni->year;
            $feb = Carbon::create($tahun, 2, 1);
            $agu = Carbon::create($tahun, 8, 1);

            if ($usiaBulan < 12.0) {
                $sudahTahunIni = Reminder::query()
                    ->where('child_id', $child->id)
                    ->where('jenis', 'vitamin_a')
                    ->whereYear('jatuh_tempo', $tahun)
                    ->whereNotNull('selesai_pada')
                    ->exists();

                if (! $sudahTahunIni) {
                    $target = $hariIni->month <= 2 ? $feb : ($hariIni->month <= 8 ? $agu : Carbon::create($tahun + 1, 2, 1));
                    Reminder::firstOrCreate(
                        [
                            'child_id' => $child->id,
                            'jenis' => 'vitamin_a',
                            'jatuh_tempo' => $target->toDateString(),
                        ],
                        [
                            'catatan' => 'Vitamin A kapsul biru (6–11 bulan), diberikan di Posyandu/Puskesmas.', // R7
                        ]
                    );
                }
            } else {
                foreach ([$feb, $agu] as $jadwal) {
                    if ($jadwal->gte($hariIni->copy()->startOfMonth())) {
                        Reminder::firstOrCreate(
                            [
                                'child_id' => $child->id,
                                'jenis' => 'vitamin_a',
                                'jatuh_tempo' => $jadwal->toDateString(),
                            ],
                            [
                                'catatan' => 'Vitamin A kapsul merah (12–59 bulan), diberikan di Posyandu/Puskesmas.', // R7
                            ]
                        );
                    }
                }
            }
        }
    }
}
