<?php

namespace App\Console\Commands;

use App\Models\Food;
use App\Models\FoodPrice;
use App\Models\RecipeTemplate;
use Illuminate\Console\Command;

class PeriksaDataGizi extends Command
{
    protected $signature = 'gizi:periksa-data';

    protected $description = 'Periksa kelengkapan data bahan pangan (kelompok WHO, harga, usia harga) dan resep.';

    public function handle(): int
    {
        $tanpaKelompok = Food::query()
            ->whereNull('kelompok_who')
            ->where('bukan_kelompok', false)
            ->orderBy('nama')
            ->pluck('nama');

        $bukanKelompok = Food::query()
            ->where('bukan_kelompok', true)
            ->orderBy('nama')
            ->pluck('nama');

        $tanpaHarga = Food::query()
            ->whereDoesntHave('prices')
            ->orderBy('nama')
            ->pluck('nama');

        $hargaLama = FoodPrice::query()
            ->with('food:id,nama')
            ->where('updated_at', '<', now()->subDays(30))
            ->get()
            ->pluck('food.nama')
            ->filter()
            ->unique()
            ->values();

        $resepTanpaBahan = RecipeTemplate::query()
            ->whereDoesntHave('ingredients')
            ->orderBy('nama')
            ->pluck('nama');

        $this->info('=== Pemeriksaan Data Gizi SUAP SEHAT ===');
        $this->line('Bahan tanpa kelompok_who (perlu verifikasi): '.$tanpaKelompok->count());
        foreach ($tanpaKelompok as $nama) {
            $this->warn("  - {$nama}");
        }

        $this->line('Bahan bukan_kelompok (lemak/minyak/bumbu): '.$bukanKelompok->count());
        foreach ($bukanKelompok as $nama) {
            $this->line("  - {$nama}");
        }

        $this->line('Bahan tanpa harga: '.$tanpaHarga->count());
        foreach ($tanpaHarga as $nama) {
            $this->warn("  - {$nama}");
        }

        $this->line('Harga lebih tua dari 30 hari: '.$hargaLama->count());
        foreach ($hargaLama as $nama) {
            $this->warn("  - {$nama}");
        }

        $this->line('Resep tanpa bahan: '.$resepTanpaBahan->count());
        foreach ($resepTanpaBahan as $nama) {
            $this->warn("  - {$nama}");
        }

        if ($tanpaKelompok->isNotEmpty()) {
            $this->error('Terdapat bahan kunci tanpa kelompok_who.');

            return self::FAILURE;
        }

        $this->info('Semua bahan kunci memiliki kelompok_who.');

        return self::SUCCESS;
    }
}
