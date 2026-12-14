<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DokumenController;
use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\SotController;
use App\Http\Middleware\CheckOhsSession;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Route;


// Guest Routes (pengguna belum login)
Route::middleware('guest')->group(function () {
    Route::view('/', 'auth.login')
        ->name('login');

    Route::post('/login', [LoginController::class,'store'])
        ->name('login.store');
});

// Authenticated Routes (pengguna sudah login)
Route::middleware(['auth', CheckOhsSession::class])->group(function () {
    Route::get('/dashboard', [AdminController::class, 'index'])
        ->name('dashboard');

    // logout
    Route::post('/logout', [LoginController::class, 'destroy'])
        ->name('logout');

    // SOT
    Route::get('/laporan-sot', SotController::class)
        ->name('sot');

    // Dokumen
    Route::get('/dokumen', DokumenController::class)
        ->name('dokumen');

    // Karyawan
    Route::get('/karyawan', KaryawanController::class)
        ->name('karyawan');
});
