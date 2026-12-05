<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class KeamananAuthTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        RateLimiter::clear('uji_rate_limit@suapsehat.id|127.0.0.1');
        parent::tearDown();
    }

    /**
     * Percobaan login ke-6 dalam 1 menit ditolak dengan pesan limit;
     * setelah maju 61 detik bisa mencoba lagi.
     */
    public function test_rate_limiting_login_dan_reset_setelah_61_detik(): void
    {
        Carbon::setTestNow('2026-12-05 10:00:00');
        $email = 'uji_rate_limit@suapsehat.id';

        User::create([
            'name' => 'Ortu Limit',
            'email' => $email,
            'password' => Hash::make('SandiRahasia123'),
            'role' => 'ortu',
            'consent_at' => now(),
        ]);

        // 5 percobaan gagal
        for ($i = 0; $i < 5; $i++) {
            $res = $this->post('/login', [
                'email' => $email,
                'password' => 'SalahTerus999',
            ]);
            $res->assertSessionHasErrors('email');
        }

        // Percobaan ke-6 langsung ditolak dengan pesan sisa detik tunggu
        $res6 = $this->post('/login', [
            'email' => $email,
            'password' => 'SandiRahasia123',
        ]);
        $res6->assertSessionHasErrors('email');
        $errorMsg = session('errors')->first('email');
        $this->assertStringContainsString('Terlalu banyak percobaan masuk', $errorMsg);
        $this->assertStringContainsString('detik', $errorMsg);
        $this->assertGuest();

        // Maju 61 detik -> hitungan kedaluwarsa dan login valid berhasil
        Carbon::setTestNow('2026-12-05 10:01:01');
        $resOk = $this->post('/login', [
            'email' => $email,
            'password' => 'SandiRahasia123',
        ]);
        $resOk->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    /**
     * Login sukses mereset hitungan percobaan gagal.
     */
    public function test_login_sukses_mereset_hitungan_rate_limit(): void
    {
        Carbon::setTestNow('2026-12-05 10:10:00');
        $email = 'uji_reset_limit@suapsehat.id';

        User::create([
            'name' => 'Ortu Reset Limit',
            'email' => $email,
            'password' => Hash::make('SandiKuat2026'),
            'role' => 'ortu',
            'consent_at' => now(),
        ]);

        // 4 percobaan gagal
        for ($i = 0; $i < 4; $i++) {
            $this->post('/login', [
                'email' => $email,
                'password' => 'Salah123456',
            ]);
        }

        // Login sukses mereset counter
        $this->post('/login', [
            'email' => $email,
            'password' => 'SandiKuat2026',
        ])->assertRedirect('/dashboard');

        $this->post('/logout');

        // Setelah logout, masih bisa salah hingga 5 kali lagi sebelum diblokir
        for ($i = 0; $i < 4; $i++) {
            $res = $this->post('/login', [
                'email' => $email,
                'password' => 'SalahLagi999',
            ]);
            $res->assertSessionHasErrors('email');
            $errors = session('errors');
            $pesan = is_array($errors) ? implode(' ', Arr::flatten($errors)) : $errors->first('email');
            $this->assertStringNotContainsString('Terlalu banyak percobaan masuk', $pesan);
        }
    }

    /**
     * Password < 10 karakter, tanpa angka, atau tanpa huruf ditolak saat registrasi;
     * password valid (>= 10 karakter, huruf + angka) diterima.
     */
    public function test_aturan_kekuatan_password_pendaftaran(): void
    {
        // 9 karakter (terlalu pendek)
        $this->post('/register', [
            'name' => 'Calon Ortu',
            'email' => 'pendek@suapsehat.id',
            'password' => 'Abcdef123',
            'password_confirmation' => 'Abcdef123',
            'persetujuan' => '1',
        ])->assertSessionHasErrors('password');

        // >= 10 karakter tetapi tanpa angka
        $this->post('/register', [
            'name' => 'Calon Ortu',
            'email' => 'tanpaangka@suapsehat.id',
            'password' => 'KataSandiPanjang',
            'password_confirmation' => 'KataSandiPanjang',
            'persetujuan' => '1',
        ])->assertSessionHasErrors('password');

        // >= 10 karakter tetapi tanpa huruf
        $this->post('/register', [
            'name' => 'Calon Ortu',
            'email' => 'tanpahuruf@suapsehat.id',
            'password' => '123456789012',
            'password_confirmation' => '123456789012',
            'persetujuan' => '1',
        ])->assertSessionHasErrors('password');

        // Valid: >= 10 karakter dengan huruf dan angka
        $resOk = $this->post('/register', [
            'name' => 'Calon Ortu Valid',
            'email' => 'valid_daftar@suapsehat.id',
            'password' => 'SandiAman2026',
            'password_confirmation' => 'SandiAman2026',
            'persetujuan' => '1',
        ]);
        $resOk->assertRedirect('/dashboard');
        $resOk->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'valid_daftar@suapsehat.id']);
    }

    /**
     * Reset password: pesan generik untuk email tak terdaftar, token kedaluwarsa ditolak,
     * token valid mengganti password dan membuat sesi lain tidak berlaku.
     */
    public function test_lupa_dan_reset_password_beserta_invalidasi_sesi(): void
    {
        // 1. Pesan generik untuk email tak terdaftar (tidak membocorkan status email)
        $resUnknown = $this->post('/lupa-password', [
            'email' => 'tidak_terdaftar@suapsehat.id',
        ]);
        $resUnknown->assertSessionHas('status', 'Jika alamat email tersebut terdaftar, tautan atur ulang kata sandi telah dikirimkan.');

        // 2. Buat user dan login untuk membentuk Sesi A
        $user = User::create([
            'name' => 'Ortu Reset',
            'email' => 'ortu_reset@suapsehat.id',
            'password' => Hash::make('PasswordLama123'),
            'role' => 'ortu',
            'consent_at' => now(),
        ]);

        $this->post('/login', [
            'email' => 'ortu_reset@suapsehat.id',
            'password' => 'PasswordLama123',
        ])->assertRedirect('/dashboard');

        $this->get('/dashboard')->assertStatus(200);
        $sesiLama = $this->app['session.store']->all();
        $rememberLama = $user->fresh()->remember_token;

        // Logout dari browser uji agar reset dilakukan sebagai pengguna terpisah
        $this->post('/logout');
        $this->flushSession();

        // 3. Token kedaluwarsa (> 60 menit) harus ditolak
        Carbon::setTestNow('2026-12-05 11:00:00');
        $tokenExpired = Password::createToken($user);
        Carbon::setTestNow('2026-12-05 12:05:00'); // +65 menit

        $resExpired = $this->post('/reset-password', [
            'token' => $tokenExpired,
            'email' => 'ortu_reset@suapsehat.id',
            'password' => 'PasswordBaru999',
            'password_confirmation' => 'PasswordBaru999',
        ]);
        $resExpired->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('PasswordLama123', $user->fresh()->password));

        // 4. Token valid mengganti password dan menonaktifkan sesi lama
        $tokenValid = Password::createToken($user);
        $resReset = $this->post('/reset-password', [
            'token' => $tokenValid,
            'email' => 'ortu_reset@suapsehat.id',
            'password' => 'PasswordBaru999',
            'password_confirmation' => 'PasswordBaru999',
        ]);
        $resReset->assertRedirect('/');
        $resReset->assertSessionHasNoErrors();

        $userSegar = $user->fresh();
        $this->assertTrue(Hash::check('PasswordBaru999', $userSegar->password));
        $this->assertNotEquals($rememberLama, $userSegar->remember_token);

        // Sesi lama yang masih membawa hash kata sandi lama tidak lagi berlaku
        $resSesiLama = $this->withSession($sesiLama)->get('/dashboard');
        $resSesiLama->assertRedirect('/');
    }

    /**
     * Setelah password di-reset, request dari sesi lain yang masih membawa cookie sesi lama
     * ditolak dan diarahkan ke halaman login pada SESSION_DRIVER=file maupun database.
     */
    public function test_reset_password_menolak_cookie_sesi_lama_pada_driver_file_dan_database(): void
    {
        $driverAsli = config('session.driver');
        $cookieName = config('session.cookie');

        try {
            foreach (['file', 'database'] as $idx => $driver) {
                config(['session.driver' => $driver]);
                $this->app['session']->setDefaultDriver($driver);
                $this->app['session']->forgetDrivers();

                $email = "uji_cookie_{$driver}_{$idx}_".uniqid().'@suapsehat.id';
                $user = User::create([
                    'name' => "Ortu Cookie {$driver}",
                    'email' => $email,
                    'password' => Hash::make('PasswordAwal2026'),
                    'role' => 'ortu',
                    'consent_at' => now(),
                ]);

                // Perangkat/Sesi 1 login dan memperoleh cookie sesi
                $resLogin = $this->post('/login', [
                    'email' => $email,
                    'password' => 'PasswordAwal2026',
                ]);
                $resLogin->assertRedirect('/dashboard');
                $cookieSesiLama = $resLogin->getCookie($cookieName)->getValue();

                // Pastikan cookie sesi lama benar-benar valid sebelum reset
                Auth::forgetGuards();
                $this->withCookie($cookieName, $cookieSesiLama)
                    ->get('/dashboard')
                    ->assertStatus(200);

                // Perangkat/Sesi 2 melakukan reset password (tanpa membawa cookie Sesi 1)
                Auth::forgetGuards();
                $this->flushSession();
                $token = Password::createToken($user);
                $this->post('/reset-password', [
                    'token' => $token,
                    'email' => $email,
                    'password' => 'PasswordBaru2026',
                    'password_confirmation' => 'PasswordBaru2026',
                ])->assertRedirect('/');

                // Perangkat/Sesi 1 mengirim request dengan cookie sesi lama -> harus ditolak & diarahkan ke login
                Auth::forgetGuards();
                $resLama = $this->withCookie($cookieName, $cookieSesiLama)
                    ->get('/dashboard');
                $resLama->assertRedirect('/');
            }
        } finally {
            config(['session.driver' => $driverAsli]);
            $this->app['session']->setDefaultDriver($driverAsli);
            $this->app['session']->forgetDrivers();
        }
    }

    /**
     * UserSeeder tidak membuat akun di environment 'production' dan membuat akun saat 'local'.
     */
    public function test_user_seeder_menghormati_environment(): void
    {
        User::whereIn('email', ['ortu@suapsehat.id', 'admin@suapsehat.id'])->delete();
        $envAsli = $this->app['env'];

        try {
            $this->app->detectEnvironment(fn () => 'production');
            (new UserSeeder)->run();
            $this->assertDatabaseMissing('users', ['email' => 'ortu@suapsehat.id']);
            $this->assertDatabaseMissing('users', ['email' => 'admin@suapsehat.id']);

            $this->app->detectEnvironment(fn () => 'local');
            (new UserSeeder)->run();
            $this->assertDatabaseHas('users', ['email' => 'ortu@suapsehat.id', 'role' => 'ortu']);
            $this->assertDatabaseHas('users', ['email' => 'admin@suapsehat.id', 'role' => 'admin']);
        } finally {
            $this->app->detectEnvironment(fn () => $envAsli);
        }
    }

    /**
     * Tidak ada password demo ter-hardcode di dalam folder kode sumber utama.
     */
    public function test_tidak_ada_password_hardcode_demo_di_repo(): void
    {
        $terlarang = [
            'ortu'.'123',
            'admin'.'123',
        ];

        $folderCek = ['app', 'database', 'tests', 'routes', 'resources'];

        foreach ($folderCek as $dir) {
            $files = File::allFiles(base_path($dir));
            foreach ($files as $file) {
                $konten = File::get($file->getPathname());
                foreach ($terlarang as $kata) {
                    $this->assertStringNotContainsString(
                        $kata,
                        $konten,
                        "Ditemukan password hardcode terlarang di {$file->getRelativePathname()}"
                    );
                }
            }
        }
    }
}
