<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChildController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FoodLogController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\ReminderController;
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
    Route::redirect('/buku-resep', '/resep', 301)->name('buku-resep.index');
    Route::post('/food-logs', [FoodLogController::class, 'store'])->name('food-logs.store');
    Route::delete('/food-logs/{foodLog}', [FoodLogController::class, 'destroy'])->name('food-logs.destroy');
    Route::post('/reminders', [ReminderController::class, 'store'])->name('reminders.store');
    Route::post('/reminders/{reminder}/selesai', [ReminderController::class, 'selesai'])->name('reminders.selesai');
    Route::post('/reminders/{reminder}/tunda', [ReminderController::class, 'tunda'])->name('reminders.tunda');
    Route::post('/reminders', [ReminderController::class, 'store'])->name('reminders.store');
    Route::post('/reminders/{reminder}/selesai', [ReminderController::class, 'selesai'])->name('reminders.selesai');
    Route::post('/reminders/{reminder}/tunda', [ReminderController::class, 'tunda'])->name('reminders.tunda');
    Route::post('/food-logs', [FoodLogController::class, 'store'])->name('food-logs.store');
    Route::delete('/food-logs/{foodLog}', [FoodLogController::class, 'destroy'])->name('food-logs.destroy');
    Route::post('/reminders', [ReminderController::class, 'store'])->name('reminders.store');
    Route::post('/reminders/{reminder}/selesai', [ReminderController::class, 'selesai'])->name('reminders.selesai');
    Route::post('/reminders/{reminder}/tunda', [ReminderController::class, 'tunda'])->name('reminders.tunda');
    Route::post('/reminders', [ReminderController::class, 'store'])->name('reminders.store');
    Route::post('/reminders/{reminder}/selesai', [ReminderController::class, 'selesai'])->name('reminders.selesai');
    Route::post('/reminders/{reminder}/tunda', [ReminderController::class, 'tunda'])->name('reminders.tunda');
    Route::post('/anggaran', [RecipeController::class, 'updateBudget'])->name('anggaran.update');
});

// Halaman Khusus Admin (auth & role:admin)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/harga', [AdminDashboardController::class, 'harga'])->name('harga');
    Route::post('/harga', [AdminDashboardController::class, 'updateHarga'])->name('harga.update');
    Route::get('/validasi', [AdminDashboardController::class, 'validasi'])->name('validasi');
    Route::post('/validasi', [AdminDashboardController::class, 'updateValidasi'])->name('validasi.update');
    Route::post('/validasi/panduan/{panduan}', [AdminDashboardController::class, 'validasiPanduan'])->name('validasi.panduan');
});
