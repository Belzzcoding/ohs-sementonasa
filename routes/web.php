<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\AktivitasController;
use App\Http\Controllers\Auth\KeamananController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PemulihanController;
use App\Http\Controllers\Auth\ProfilController;
use App\Http\Controllers\DokumenController;
use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\KelolaDokumenController;
use App\Http\Controllers\KelolaAgendaController;
use App\Http\Controllers\KelolaKaryawanController;
use App\Http\Controllers\KelolaKpiController;
use App\Http\Controllers\KelolaSotController;
use App\Http\Controllers\PengelolaanSotController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\PeriodeController;
use App\Http\Controllers\SotController;
use App\Http\Middleware\CheckOhsSession;
use Illuminate\Support\Facades\Route;

// Guest Routes (pengguna belum login)
Route::middleware('guest')->group(function () {
    Route::view('/', 'auth.login')->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::view('/lupa-password', 'auth.lupa-password')->name('password.request');
    Route::post('/lupa-password', [PemulihanController::class, 'kirim'])
        ->middleware('throttle:20,10,ohs-lupa:')->name('password.email');
    Route::view('/reset-password', 'auth.reset-password')->name('password.reset');
    Route::post('/reset-password', [PemulihanController::class, 'simpan'])
        ->middleware('throttle:15,10,ohs-reset:')->name('password.update');
});

// Authenticated Routes (pengguna sudah login)
Route::middleware(['auth', CheckOhsSession::class])->group(function () {
    // logout
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Portal Terpadu
    Route::view('/portal-terpadu', 'portal.index')->name('portal');

    Route::prefix('akun')->name('akun.')->group(function () {
        Route::get('/sesi', [KeamananController::class, 'waktu'])->name('sesi');
        Route::post('/aktivitas', [KeamananController::class, 'waktu'])->name('aktivitas');

        Route::controller(ProfilController::class)->group(function () {
            Route::get('/profil', 'edit')->name('profil');
            Route::patch('/profil', 'nama')->name('nama');
            Route::post('/email', 'kirim')->middleware('throttle:3,10,ohs-kirim:')->name('email');
            Route::put('/email', 'verifikasi')->middleware('throttle:6,10,ohs-kode:')->name('verifikasi');
            Route::delete('/email', 'batal')->name('batal');
        });
    });

    // Setiap akun hanya boleh mengelola keamanan sesinya sendiri.
    Route::get('/akun/keamanan', [KeamananController::class, 'index'])->name('akun.keamanan');
    Route::middleware('throttle:keamanan-akun')->group(function () {
        Route::put('/akun/password', [KeamananController::class, 'password'])->name('akun.password');
        Route::delete('/akun/perangkat/{perangkat}', [KeamananController::class, 'cabut'])
            ->whereUuid('perangkat')->name('akun.cabut');
        Route::delete('/akun/sesi-lain', [KeamananController::class, 'keluarLain'])->name('akun.sesi-lain');
    });

    Route::middleware('can:laporan.view')->group(function () {
        // Dashboard
        Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');
        // SOT
        Route::get('/laporan-sot', SotController::class)->name('sot');
        // Dokumen
        Route::get('/dokumen', DokumenController::class)->name('dokumen');
        // Karyawan
        Route::get('/karyawan', KaryawanController::class)->name('karyawan');
        Route::post('/karyawan/daftar', [KaryawanController::class, 'daftar'])
            ->middleware('can:karyawan.detail')->name('karyawan.daftar');
        // Agenda
        Route::get('/agenda', [AgendaController::class, 'index'])->name('agenda');
        Route::get('/agenda/{agenda}', [AgendaController::class, 'show'])->name('agenda.show');
    });

    Route::prefix('ekspor')->name('ekspor.')->middleware('throttle:10,1,ohs-ekspor:')->group(function () {
        Route::post('/kpi', [AdminController::class, 'ekspor'])
            ->middleware(['can:laporan.view', 'can:kpi.export'])->name('kpi');
        Route::post('/sot', [SotController::class, 'ekspor'])
            ->middleware(['can:laporan.view', 'can:sot.export'])->name('sot');
        Route::post('/karyawan', [KaryawanController::class, 'ekspor'])
            ->middleware(['can:laporan.view', 'can:karyawan.detail', 'can:karyawan.export'])->name('karyawan');
        Route::post('/aktivitas', [AktivitasController::class, 'ekspor'])
            ->middleware(['can:aktivitas.view', 'can:aktivitas.export'])->name('aktivitas');
    });

    // Kelola Data
    Route::prefix('kelola')->name('kelola.')->middleware('can:kelola.view')->group(function () {
        Route::get('/periode', [PeriodeController::class, 'index'])->name('periode.index');
        Route::patch('/periode/{modul}/{periode}', [PeriodeController::class, 'ubah'])
            ->where('periode', '[1-9][0-9]{3}-(0[1-9]|1[0-2])')
            ->middleware('can:periode.manage')->name('periode.ubah');

        // KPI
        Route::prefix('kpi')->name('kpi.')->controller(KelolaKpiController::class)
            ->where(['periode' => '[1-9][0-9]{3}-(0[1-9]|1[0-2])'])->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/hitung', 'hitung')->name('hitung');
                Route::get('/{periode}', 'edit')->name('edit');
                Route::put('/{periode}', 'simpan')->name('simpan');
                Route::patch('/{periode}/terbitkan', 'terbitkan')
                    ->middleware('can:kpi.publish')->name('terbitkan');
            });

        // SOT
        Route::prefix('sot')->name('sot.')->controller(KelolaSotController::class)
            ->middleware('can:sot.import')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/periksa', 'periksa')->middleware('throttle:10,1')->name('periksa');
                Route::post('/simpan', 'simpan')->name('simpan');
                Route::post('/batal', 'batal')->name('batal');
            });

        Route::prefix('sot/{periode}')->name('sot.')->controller(PengelolaanSotController::class)
            ->where(['periode' => '20[0-9]{2}-(0[1-9]|1[0-2])'])
            ->middleware(['can:sot.import', 'can:data.update'])->group(function () {
                Route::get('/target', 'target')->name('target');
                Route::put('/target', 'simpanTarget')->name('target.simpan');
                Route::get('/temuan', 'temuan')->name('temuan');
                Route::patch('/temuan', 'simpanStatus')->name('temuan.simpan');
            });

        // Karyawan
        Route::prefix('karyawan')->name('karyawan.')->controller(KelolaKaryawanController::class)
            ->middleware('can:karyawan.import')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/periksa', 'periksa')->middleware('throttle:10,1')->name('periksa');
                Route::post('/simpan', 'simpan')->name('simpan');
                Route::post('/batal', 'batal')->name('batal');
            });

        // Dokumen
        Route::controller(KelolaDokumenController::class)->prefix('dokumen')->name('dokumen.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->middleware('can:data.create')->name('store');
            Route::put('/{dokumen}', 'update')->middleware('can:data.update')->name('update');
            Route::delete('/{dokumen}', 'destroy')->middleware('can:data.delete')->name('destroy');
            Route::patch('/{dokumen}/pulihkan', 'restore')->middleware('can:data.restore')->withTrashed()->name('restore');
        });

        // Agenda
        Route::prefix('agenda')->name('agenda.')->controller(KelolaAgendaController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->middleware('can:data.create')->name('store');
            Route::put('/{agenda}', 'update')->middleware('can:data.update')->name('update');
            Route::patch('/{agenda}/batalkan', 'batalkan')->middleware('can:data.update')->name('batalkan');
            Route::patch('/{agenda}/selesai', 'selesai')->middleware('can:data.update')->name('selesai');
        });
    });

    // Riwayat Aktivitas dan Manajemen Pengguna
    Route::get('/aktivitas', AktivitasController::class)->middleware('can:aktivitas.view')->name('aktivitas.index');
    Route::middleware('can:pengguna.manage')->group(function () {
        Route::resource('pengguna', PenggunaController::class)
            ->parameters(['pengguna' => 'pengguna'])
            ->middlewareFor('update', 'throttle:keamanan-akun')
            ->only(['index', 'store', 'update', 'destroy']);
        Route::patch('/pengguna/{pengguna}/pulihkan', [PenggunaController::class, 'restore'])
            ->withTrashed()->name('pengguna.restore');
    });
});
