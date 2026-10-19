@echo off
chcp 65001 >nul
setlocal
cd /d "%~dp0"
title Hapus folder lama (nama peran disamakan)
echo.
if not exist artisan (
    echo [GAGAL] Jalankan file ini dari folder utama proyek, yaitu yang berisi file "artisan".
    pause
    exit /b 1
)
if not exist "app\Http\Controllers\KepalaGizi" (
    echo [GAGAL] Folder baru app\Http\Controllers\KepalaGizi belum ada.
    echo         Timpa dulu semua berkas dari zip revisi ke folder ini, lalu jalankan file ini lagi.
    pause
    exit /b 1
)
if not exist "app\Http\Controllers\PetugasGizi" (
    echo [GAGAL] Folder baru app\Http\Controllers\PetugasGizi belum ada. Timpa dulu semua berkas dari zip revisi.
    pause
    exit /b 1
)
echo ==============================================
echo  Menghapus folder dan berkas LAMA yang sudah
echo  digantikan nama baru (Kepala Gizi / Petugas Gizi)
echo ==============================================
echo.
set JUMLAH=0
call :hapusfolder "app\Http\Controllers\Operator"
call :hapusfolder "app\Http\Controllers\AhliGizi"
call :hapusfolder "resources\views\operator"
call :hapusfolder "resources\views\ahligizi"
call :hapusfolder "resources\views\partials\operator"
call :hapusfolder "resources\views\partials\ahligizi"
call :hapusfolder "tests\Feature\Operator"
call :hapusberkas "resources\views\layouts\operator.blade.php"
call :hapusberkas "resources\views\layouts\ahligizi.blade.php"
call :hapusberkas "tests\Feature\DashboardAhliGiziTest.php"
echo.
echo Selesai. Yang terhapus: %JUMLAH%
echo.
echo Langkah berikutnya:
echo   php artisan migrate
echo   php artisan optimize:clear
echo   php artisan view:clear
echo.
pause
exit /b 0

:hapusfolder
if exist "%~1" (
    rmdir /s /q "%~1"
    echo [hapus] %~1
    set /a JUMLAH+=1
) else (
    echo [lewati] %~1 ^(sudah tidak ada^)
)
exit /b 0

:hapusberkas
if exist "%~1" (
    del /q "%~1"
    echo [hapus] %~1
    set /a JUMLAH+=1
) else (
    echo [lewati] %~1 ^(sudah tidak ada^)
)
exit /b 0
