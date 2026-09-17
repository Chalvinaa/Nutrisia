<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Operator;
use App\Http\Controllers\AhliGizi;

/* Auth */
Route::get('/', [AuthController::class, 'showLogin'])->name('login');
Route::get('/operator/login', [AuthController::class, 'showOperatorLogin'])->name('operator.login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

/* Reset kata sandi — KHUSUS Operator */
use App\Http\Controllers\PasswordResetController;
Route::get('/operator/lupa-password',  [PasswordResetController::class, 'showForgot'])->name('operator.password.forgot');
Route::post('/operator/lupa-password', [PasswordResetController::class, 'sendLink'])->name('operator.password.email');
Route::get('/operator/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('operator.password.reset');
Route::post('/operator/reset-password', [PasswordResetController::class, 'reset'])->name('operator.password.update');

/* Alias "kategori" -> menu index (dipakai di sidebar operator) */
Route::get('/kategori/{kategori?}', fn ($kategori = 'pagi') => redirect()->route('operator.menu.index', $kategori))
    ->name('kategori');

/* ===================== AHLI GIZI ===================== */
Route::middleware(['auth', 'role:ahli_gizi'])->prefix('ahli-gizi')->name('ahligizi.')->group(function () {
    Route::get('/dashboard', [AhliGizi\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/pasien',               [AhliGizi\PasienController::class, 'index'])->name('pasien.index');
    Route::get('/pasien/create',        [AhliGizi\PasienController::class, 'create'])->name('pasien.create');
    Route::post('/pasien',              [AhliGizi\PasienController::class, 'store'])->name('pasien.store');
    Route::get('/pasien/{pasien}',      [AhliGizi\PasienController::class, 'show'])->name('pasien.show');
    Route::get('/pasien/{pasien}/dashboard', [AhliGizi\PasienController::class, 'dashboard'])->name('pasien.dashboard');
    Route::get('/pasien/{pasien}/edit', [AhliGizi\PasienController::class, 'edit'])->name('pasien.edit');
    Route::put('/pasien/{pasien}',      [AhliGizi\PasienController::class, 'update'])->name('pasien.update');

    Route::get('/konsultasi',        [AhliGizi\KonsultasiController::class, 'index'])->name('konsultasi.index');
    Route::get('/konsultasi/create', [AhliGizi\KonsultasiController::class, 'create'])->name('konsultasi.create');
    Route::post('/konsultasi/proses', [AhliGizi\KonsultasiController::class, 'proses'])->name('konsultasi.proses');
    Route::get('/konsultasi/hasil',   [AhliGizi\KonsultasiController::class, 'hasil'])->name('konsultasi.hasil');
    Route::get('/konsultasi/detail-perhitungan', [AhliGizi\KonsultasiController::class, 'detailPerhitungan'])->name('konsultasi.detail');
    Route::get('/konsultasi/sesuaikan',[AhliGizi\KonsultasiController::class, 'sesuaikan'])->name('konsultasi.sesuaikan');
    Route::post('/konsultasi',       [AhliGizi\KonsultasiController::class, 'store'])->name('konsultasi.store');
    Route::get('/konsultasi/print',  [AhliGizi\KonsultasiController::class, 'print'])->name('konsultasi.print');

    // Daftar menu (hanya-baca untuk Ahli Gizi)
    Route::get('/menu/{kategori?}',     [AhliGizi\MenuController::class, 'index'])->name('menu.index');

    Route::get('/riwayat/{konsultasi}', [AhliGizi\RiwayatController::class, 'show'])->name('riwayat.show');

    Route::get('/profil',            [AhliGizi\ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('/profil/password',   [AhliGizi\ProfilController::class, 'password'])->name('profil.password');
    // Catatan: ahli gizi TIDAK dapat mengubah informasi akun (nama/username/email).
    // Perubahan itu hanya lewat Operator > Manajemen User.
});

/* ===================== OPERATOR ===================== */
Route::middleware(['auth', 'role:operator'])->prefix('operator')->name('operator.')->group(function () {
    Route::get('/dashboard', [Operator\DashboardController::class, 'index'])->name('dashboard');

    // Users
    Route::get('/users',               [Operator\UserController::class, 'index'])->name('users.index');
    Route::get('/users/create',        [Operator\UserController::class, 'create'])->name('users.create');
    Route::post('/users',              [Operator\UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit',   [Operator\UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}',        [Operator\UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}',     [Operator\UserController::class, 'toggle'])->name('users.toggle');

    // Menu (kategori = waktu makan)
    Route::get('/menu/{kategori}',              [Operator\MenuController::class, 'index'])->name('menu.index');
    Route::get('/menu/{kategori}/create',       [Operator\MenuController::class, 'create'])->name('menu.create');
    Route::post('/menu/{kategori}/import',      [Operator\MenuController::class, 'import'])->name('menu.import');
    Route::post('/menu/{kategori}',             [Operator\MenuController::class, 'store'])->name('menu.store');
    Route::get('/menu/{kategori}/{menu}/edit',  [Operator\MenuController::class, 'edit'])->name('menu.edit');
    Route::put('/menu/{kategori}/{menu}',       [Operator\MenuController::class, 'update'])->name('menu.update');
    Route::post('/menu/{kategori}/{menu}/toggle', [Operator\MenuController::class, 'toggle'])->name('menu.toggle');
    Route::delete('/menu/{kategori}/{menu}',      [Operator\MenuController::class, 'destroy'])->name('menu.destroy');

    // Pembagian persentase waktu makan (dapat diubah Operator)
    Route::get('/pembagian-makan',       [Operator\PembagianMakanController::class, 'index'])->name('pembagian-makan.index');
    Route::get('/pembagian-makan/edit',  [Operator\PembagianMakanController::class, 'edit'])->name('pembagian-makan.edit');
    Route::put('/pembagian-makan',       [Operator\PembagianMakanController::class, 'update'])->name('pembagian-makan.update');

    // Penyakit
    Route::get('/penyakit',                 [Operator\PenyakitController::class, 'index'])->name('penyakit.index');
    Route::get('/penyakit/create',          [Operator\PenyakitController::class, 'create'])->name('penyakit.create');
    Route::post('/penyakit',                [Operator\PenyakitController::class, 'store'])->name('penyakit.store');
    Route::get('/penyakit/{penyakit}',      [Operator\PenyakitController::class, 'show'])->name('penyakit.show');
    Route::get('/penyakit/{penyakit}/edit', [Operator\PenyakitController::class, 'edit'])->name('penyakit.edit');
    Route::put('/penyakit/{penyakit}',      [Operator\PenyakitController::class, 'update'])->name('penyakit.update');
    Route::post('/penyakit/{penyakit}/toggle', [Operator\PenyakitController::class, 'toggle'])->name('penyakit.toggle');
    Route::delete('/penyakit/{penyakit}',      [Operator\PenyakitController::class, 'destroy'])->name('penyakit.destroy');

    // Bobot (1 set = 1 penyakit)
    Route::get('/bobot',                 [Operator\BobotController::class, 'index'])->name('bobot.index');
    Route::get('/bobot/create',          [Operator\BobotController::class, 'create'])->name('bobot.create');
    Route::post('/bobot',                [Operator\BobotController::class, 'store'])->name('bobot.store');
    Route::get('/bobot/{penyakit}/edit', [Operator\BobotController::class, 'edit'])->name('bobot.edit');
    Route::put('/bobot/{penyakit}',      [Operator\BobotController::class, 'update'])->name('bobot.update');

    // Laporan & Log
    Route::get('/laporan',          [Operator\LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/{jenis}',  [Operator\LaporanController::class, 'show'])->name('laporan.show');
    Route::get('/log',              [Operator\LogController::class, 'index'])->name('log.index');

    // Profil
    Route::get('/profil',          [Operator\ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('/profil',          [Operator\ProfilController::class, 'update'])->name('profil.update');
    Route::put('/profil/password', [Operator\ProfilController::class, 'password'])->name('profil.password');
});
