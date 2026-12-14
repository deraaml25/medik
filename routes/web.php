<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminKontenController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChildController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FoodLogController;
use App\Http\Controllers\KatalogResepController;
use App\Http\Controllers\MateriController;
use App\Http\Controllers\PrivasiController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\ReminderController;
use App\Http\Controllers\ResepFavoritController;
use Illuminate\Support\Facades\Route;

// Halaman pengenalan & Login
Route::get('/', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Lupa & Reset Password
Route::get('/lupa-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/lupa-password', [AuthController::class, 'sendResetLink'])->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password/{token?}', [AuthController::class, 'resetPassword'])->name('password.update');

// Halaman Khusus Orang Tua (auth & role:ortu)
Route::middleware(['auth', 'role:ortu'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/anak', [ChildController::class, 'index'])->name('anak.index');
    Route::post('/anak', [ChildController::class, 'storeOrUpdate'])->name('anak.store');
    Route::post('/anak/pilih', [ChildController::class, 'pilihAktif'])->name('anak.pilih');
    Route::delete('/anak/{child}', [ChildController::class, 'destroyChild'])->name('anak.destroy');

    Route::post('/pengukuran', [ChildController::class, 'storeMeasurement'])->name('pengukuran.store');
    Route::delete('/pengukuran/{measurement}', [ChildController::class, 'destroyMeasurement'])->name('pengukuran.destroy');

    Route::get('/resep', [RecipeController::class, 'index'])->name('resep.index');
    Route::get('/katalog-resep', [KatalogResepController::class, 'index'])->name('katalog-resep.index');
    Route::get('/katalog-resep/{resep}', [KatalogResepController::class, 'show'])->name('katalog-resep.show');
    Route::get('/resep-tersimpan', [ResepFavoritController::class, 'index'])->name('resep-favorit.index');
    Route::post('/katalog-resep/{resep}/favorit', [ResepFavoritController::class, 'store'])->name('resep-favorit.store');
    Route::delete('/katalog-resep/{resep}/favorit', [ResepFavoritController::class, 'destroy'])->name('resep-favorit.destroy');
    Route::get('/materi', [MateriController::class, 'index'])->name('materi.index');
    Route::get('/materi-tersimpan', [MateriController::class, 'tersimpan'])->name('materi.tersimpan');
    Route::get('/materi/{materi:slug}', [MateriController::class, 'show'])->name('materi.show');
    Route::post('/materi/{materi}/simpan', [MateriController::class, 'simpan'])->name('materi.simpan');
    Route::delete('/materi/{materi}/simpan', [MateriController::class, 'hapusSimpan'])->name('materi.hapus-simpan');
    Route::get('/materi', [MateriController::class, 'index'])->name('materi.index');
    Route::get('/materi-tersimpan', [MateriController::class, 'tersimpan'])->name('materi.tersimpan');
    Route::get('/materi/{materi:slug}', [MateriController::class, 'show'])->name('materi.show');
    Route::post('/materi/{materi}/simpan', [MateriController::class, 'simpan'])->name('materi.simpan');
    Route::delete('/materi/{materi}/simpan', [MateriController::class, 'hapusSimpan'])->name('materi.hapus-simpan');
    Route::redirect('/buku-resep', '/resep', 301)->name('buku-resep.index');
    Route::post('/food-logs', [FoodLogController::class, 'store'])->name('food-logs.store');
    Route::delete('/food-logs/{foodLog}', [FoodLogController::class, 'destroy'])->name('food-logs.destroy');
    Route::post('/reminders', [ReminderController::class, 'store'])->name('reminders.store');
    Route::post('/reminders/{reminder}/selesai', [ReminderController::class, 'selesai'])->name('reminders.selesai');
    Route::post('/reminders/{reminder}/tunda', [ReminderController::class, 'tunda'])->name('reminders.tunda');
    Route::get('/privasi', [PrivasiController::class, 'index'])->name('privasi.index');
    Route::get('/privasi/ekspor-csv/{child}', [PrivasiController::class, 'eksporCsv'])->name('privasi.ekspor-csv');
    Route::get('/privasi/ekspor-pdf/{child}', [PrivasiController::class, 'eksporPdf'])->name('privasi.ekspor-pdf');
    Route::delete('/privasi/akun', [PrivasiController::class, 'hapusAkun'])->name('privasi.hapus-akun');
    Route::get('/privasi', [PrivasiController::class, 'index'])->name('privasi.index');
    Route::get('/privasi/ekspor-csv/{child}', [PrivasiController::class, 'eksporCsv'])->name('privasi.ekspor-csv');
    Route::get('/privasi/ekspor-pdf/{child}', [PrivasiController::class, 'eksporPdf'])->name('privasi.ekspor-pdf');
    Route::delete('/privasi/akun', [PrivasiController::class, 'hapusAkun'])->name('privasi.hapus-akun');
    Route::post('/anggaran', [RecipeController::class, 'updateBudget'])->name('anggaran.update');
});

// Halaman Khusus Admin (auth & role:admin)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/harga', [AdminDashboardController::class, 'harga'])->name('harga');
    Route::post('/harga/tambah', [AdminDashboardController::class, 'storeHarga'])->name('harga.store');
    Route::post('/harga', [AdminDashboardController::class, 'updateHarga'])->name('harga.update');
    Route::get('/validasi', [AdminDashboardController::class, 'validasi'])->name('validasi');
    Route::post('/validasi', [AdminDashboardController::class, 'updateValidasi'])->name('validasi.update');
    Route::post('/validasi/panduan/{panduan}', [AdminDashboardController::class, 'validasiPanduan'])->name('validasi.panduan');
    Route::post('/validasi/materi/{materi}', [AdminKontenController::class, 'validasiMateri'])->name('validasi.materi');

    Route::get('/resep', [AdminKontenController::class, 'resepIndex'])->name('resep.index');
    Route::get('/resep/buat', [AdminKontenController::class, 'resepCreate'])->name('resep.create');
    Route::post('/resep', [AdminKontenController::class, 'resepStore'])->name('resep.store');
    Route::get('/resep/{resep}/edit', [AdminKontenController::class, 'resepEdit'])->name('resep.edit');
    Route::put('/resep/{resep}', [AdminKontenController::class, 'resepUpdate'])->name('resep.update');
    Route::delete('/resep/{resep}', [AdminKontenController::class, 'resepDestroy'])->name('resep.destroy');

    Route::get('/materi', [AdminKontenController::class, 'materiIndex'])->name('materi.index');
    Route::get('/materi/buat', [AdminKontenController::class, 'materiCreate'])->name('materi.create');
    Route::post('/materi', [AdminKontenController::class, 'materiStore'])->name('materi.store');
    Route::get('/materi/{materi}/edit', [AdminKontenController::class, 'materiEdit'])->name('materi.edit');
    Route::put('/materi/{materi}', [AdminKontenController::class, 'materiUpdate'])->name('materi.update');
    Route::delete('/materi/{materi}', [AdminKontenController::class, 'materiDestroy'])->name('materi.destroy');
});
