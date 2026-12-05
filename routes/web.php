<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BukuResepController;
use App\Http\Controllers\ChildController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RecipeController;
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
    Route::delete('/anak/{child}', [ChildController::class, 'destroyChild'])->name('anak.destroy');

    Route::post('/pengukuran', [ChildController::class, 'storeMeasurement'])->name('pengukuran.store');
    Route::delete('/pengukuran/{measurement}', [ChildController::class, 'destroyMeasurement'])->name('pengukuran.destroy');

    Route::get('/resep', [RecipeController::class, 'index'])->name('resep.index');
    Route::get('/buku-resep', [BukuResepController::class, 'index'])->name('buku-resep.index');
    Route::post('/anggaran', [RecipeController::class, 'updateBudget'])->name('anggaran.update');
});

// Halaman Khusus Admin (auth & role:admin)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/harga', [AdminDashboardController::class, 'harga'])->name('harga');
    Route::post('/harga', [AdminDashboardController::class, 'updateHarga'])->name('harga.update');
    Route::get('/validasi', [AdminDashboardController::class, 'validasi'])->name('validasi');
    Route::post('/validasi', [AdminDashboardController::class, 'updateValidasi'])->name('validasi.update');
});
