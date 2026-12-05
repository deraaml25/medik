<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /**
     * Seed akun demo orang tua & admin hanya pada environment local dan testing.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('PERINGATAN: UserSeeder dilewati pada environment produksi dan tidak membuat akun apa pun.');

            return;
        }

        $ortuPassword = env('SEED_ORTU_PASSWORD');
        if (! is_string($ortuPassword) || trim($ortuPassword) === '') {
            $ortuPassword = Str::password(16);
            $this->command?->info("Password akun demo ortu@suapsehat.id: {$ortuPassword}");
        }

        $adminPassword = env('SEED_ADMIN_PASSWORD');
        if (! is_string($adminPassword) || trim($adminPassword) === '') {
            $adminPassword = Str::password(16);
            $this->command?->info("Password akun demo admin@suapsehat.id: {$adminPassword}");
        }

        User::updateOrCreate(
            ['email' => 'ortu@suapsehat.id'],
            [
                'name' => 'Ibu Sari',
                'password' => Hash::make($ortuPassword),
                'role' => 'ortu',
                'consent_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@suapsehat.id'],
            [
                'name' => 'Admin Gizi',
                'password' => Hash::make($adminPassword),
                'role' => 'admin',
                'consent_at' => now(),
            ]
        );
    }
}
