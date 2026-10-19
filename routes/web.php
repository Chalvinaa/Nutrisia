<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\KepalaGizi;
use App\Http\Controllers\PetugasGizi;

/* Auth */
Route::get('/', [AuthController::class, 'showLogin'])->name('login');
Route::get('/kepala-gizi/login', [AuthController::class, 'showKepalaGiziLogin'])->name('kepalagizi.login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

/* Reset kata sandi — KHUSUS Kepala Gizi */
use App\Http\Controllers\PasswordResetController;
Route::get('/kepala-gizi/lupa-password',  [PasswordResetController::class, 'showForgot'])->name('kepalagizi.password.forgot');
Route::post('/kepala-gizi/lupa-password', [PasswordResetController::class, 'sendLink'])->name('kepalagizi.password.email');
Route::get('/kepala-gizi/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('kepalagizi.password.reset');
Route::post('/kepala-gizi/reset-password', [PasswordResetController::class, 'reset'])->name('kepalagizi.password.update');

/* Alias "kategori" -> menu index (dipakai di sidebar kepala gizi) */
Route::get('/kategori/{kategori?}', fn ($kategori = 'pagi') => redirect()->route('kepalagizi.menu.index', $kategori))
    ->name('kategori');

/* ===================== PETUGAS GIZI ===================== */
Route::middleware(['auth', 'role:petugas_gizi'])->prefix('petugas-gizi')->name('petugasgizi.')->group(function () {
    Route::get('/dashboard', [PetugasGizi\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/pasien',               [PetugasGizi\PasienController::class, 'index'])->name('pasien.index');
    Route::get('/pasien/create',        [PetugasGizi\PasienController::class, 'create'])->name('pasien.create');
    Route::post('/pasien',              [PetugasGizi\PasienController::class, 'store'])->name('pasien.store');
    Route::post('/pasien/import',       [PetugasGizi\PasienController::class, 'import'])->name('pasien.import');
    Route::get('/pasien/{pasien}',      [PetugasGizi\PasienController::class, 'show'])->name('pasien.show');
    Route::get('/pasien/{pasien}/edit', [PetugasGizi\PasienController::class, 'edit'])->name('pasien.edit');
    Route::put('/pasien/{pasien}',      [PetugasGizi\PasienController::class, 'update'])->name('pasien.update');

    Route::get('/konsultasi',        [PetugasGizi\KonsultasiController::class, 'index'])->name('konsultasi.index');
    Route::get('/konsultasi/create', [PetugasGizi\KonsultasiController::class, 'create'])->name('konsultasi.create');
    Route::post('/konsultasi/proses', [PetugasGizi\KonsultasiController::class, 'proses'])->name('konsultasi.proses');
    Route::get('/konsultasi/hasil',   [PetugasGizi\KonsultasiController::class, 'hasil'])->name('konsultasi.hasil');
    Route::get('/konsultasi/detail-perhitungan', [PetugasGizi\KonsultasiController::class, 'detailPerhitungan'])->name('konsultasi.detail');
    Route::get('/konsultasi/sesuaikan',[PetugasGizi\KonsultasiController::class, 'sesuaikan'])->name('konsultasi.sesuaikan');
    Route::post('/konsultasi',       [PetugasGizi\KonsultasiController::class, 'store'])->name('konsultasi.store');
    Route::get('/konsultasi/print',  [PetugasGizi\KonsultasiController::class, 'print'])->name('konsultasi.print');

    // Daftar menu (hanya-baca untuk Petugas Gizi)
    Route::get('/menu/{kategori?}',     [PetugasGizi\MenuController::class, 'index'])->name('menu.index');

    Route::get('/riwayat/{konsultasi}', [PetugasGizi\RiwayatController::class, 'show'])->name('riwayat.show');
    Route::get('/riwayat/{konsultasi}/detail', [PetugasGizi\RiwayatController::class, 'detailPerhitungan'])->name('riwayat.detail');

    Route::get('/profil',            [PetugasGizi\ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('/profil/password',   [PetugasGizi\ProfilController::class, 'password'])->name('profil.password');
    // Catatan: petugas gizi TIDAK dapat mengubah informasi akun (nama/username/email).
    // Perubahan itu hanya lewat Kepala Gizi > Manajemen User.
});

/* ===================== KEPALA GIZI ===================== */
Route::middleware(['auth', 'role:kepala_gizi'])->prefix('kepala-gizi')->name('kepalagizi.')->group(function () {
    Route::get('/dashboard', [KepalaGizi\DashboardController::class, 'index'])->name('dashboard');

    // Users
    Route::get('/users',               [KepalaGizi\UserController::class, 'index'])->name('users.index');
    Route::get('/users/create',        [KepalaGizi\UserController::class, 'create'])->name('users.create');
    Route::post('/users',              [KepalaGizi\UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit',   [KepalaGizi\UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}',        [KepalaGizi\UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}',     [KepalaGizi\UserController::class, 'toggle'])->name('users.toggle');

    // Menu (kategori = waktu makan)
    Route::get('/menu/{kategori}',              [KepalaGizi\MenuController::class, 'index'])->name('menu.index');
    Route::get('/menu/{kategori}/create',       [KepalaGizi\MenuController::class, 'create'])->name('menu.create');
    Route::get('/menu/{kategori}/export',       [KepalaGizi\MenuController::class, 'export'])->name('menu.export');
    Route::post('/menu/{kategori}/import',      [KepalaGizi\MenuController::class, 'import'])->name('menu.import');
    Route::post('/menu/{kategori}',             [KepalaGizi\MenuController::class, 'store'])->name('menu.store');
    Route::get('/menu/{kategori}/{menu}/edit',  [KepalaGizi\MenuController::class, 'edit'])->name('menu.edit');
    Route::put('/menu/{kategori}/{menu}',       [KepalaGizi\MenuController::class, 'update'])->name('menu.update');
    Route::post('/menu/{kategori}/{menu}/toggle', [KepalaGizi\MenuController::class, 'toggle'])->name('menu.toggle');
    Route::delete('/menu/{kategori}/{menu}',      [KepalaGizi\MenuController::class, 'destroy'])->name('menu.destroy');

    // Pembagian persentase waktu makan (dapat diubah Kepala Gizi)
    Route::get('/pembagian-makan',       [KepalaGizi\PembagianMakanController::class, 'index'])->name('pembagian-makan.index');
    Route::get('/pembagian-makan/edit',  [KepalaGizi\PembagianMakanController::class, 'edit'])->name('pembagian-makan.edit');
    Route::put('/pembagian-makan',       [KepalaGizi\PembagianMakanController::class, 'update'])->name('pembagian-makan.update');

    // Penyakit
    Route::get('/penyakit',                 [KepalaGizi\PenyakitController::class, 'index'])->name('penyakit.index');
    Route::get('/penyakit/create',          [KepalaGizi\PenyakitController::class, 'create'])->name('penyakit.create');
    Route::post('/penyakit',                [KepalaGizi\PenyakitController::class, 'store'])->name('penyakit.store');
    Route::get('/penyakit/{penyakit}',      [KepalaGizi\PenyakitController::class, 'show'])->name('penyakit.show');
    Route::get('/penyakit/{penyakit}/edit', [KepalaGizi\PenyakitController::class, 'edit'])->name('penyakit.edit');
    Route::put('/penyakit/{penyakit}',      [KepalaGizi\PenyakitController::class, 'update'])->name('penyakit.update');
    Route::post('/penyakit/{penyakit}/toggle', [KepalaGizi\PenyakitController::class, 'toggle'])->name('penyakit.toggle');
    Route::delete('/penyakit/{penyakit}',      [KepalaGizi\PenyakitController::class, 'destroy'])->name('penyakit.destroy');

    // Bobot (1 set = 1 penyakit)
    Route::get('/bobot',                 [KepalaGizi\BobotController::class, 'index'])->name('bobot.index');
    Route::get('/bobot/create',          [KepalaGizi\BobotController::class, 'create'])->name('bobot.create');
    Route::post('/bobot',                [KepalaGizi\BobotController::class, 'store'])->name('bobot.store');
    Route::get('/bobot/{penyakit}/edit', [KepalaGizi\BobotController::class, 'edit'])->name('bobot.edit');
    Route::put('/bobot/{penyakit}',      [KepalaGizi\BobotController::class, 'update'])->name('bobot.update');

    // Laporan
    Route::get('/laporan',          [KepalaGizi\LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/{jenis}',  [KepalaGizi\LaporanController::class, 'show'])->name('laporan.show');

    // Profil
    Route::get('/profil',          [KepalaGizi\ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('/profil',          [KepalaGizi\ProfilController::class, 'update'])->name('profil.update');
    Route::put('/profil/password', [KepalaGizi\ProfilController::class, 'password'])->name('profil.password');
});
