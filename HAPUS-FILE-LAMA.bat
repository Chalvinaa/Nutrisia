@echo off
chcp 65001 >nul
setlocal
cd /d "%~dp0"
title Hapus file lama Nutrisia
echo.
if not exist artisan (
    echo [GAGAL] Jalankan file ini dari folder utama proyek, yaitu yang berisi file "artisan".
    pause
    exit /b 1
)
echo ==============================================
echo  Menghapus file lama yang sudah tidak dipakai
echo  (hanya file yang memang sudah dibuang di revisi ini)
echo ==============================================
echo.
set JUMLAH=0
call :hapus "app\Http\Controllers\Admin\DashboardController.php"
call :hapus "app\Http\Controllers\Operator\LogController.php"
call :hapus "app\Http\Controllers\ProfilController.php"
call :hapus "app\Models\DetailPasien.php"
call :hapus "app\Models\HasilRekomendasi.php"
call :hapus "app\Models\Kondisi.php"
call :hapus "app\Models\LogAktivitas.php"
call :hapus "app\Services\BatasGiziService.php"
call :hapus "config\batas_gizi.php"
call :hapus "database\seeders\KondisiSeeder.php"
call :hapus "resources\views\ahli-gizi\dashboard.blade.php"
call :hapus "resources\views\ahli-gizi\konsultasi\create.blade.php"
call :hapus "resources\views\ahli-gizi\konsultasi\hasil.blade.php"
call :hapus "resources\views\ahli-gizi\konsultasi\partials\stepper.blade.php"
call :hapus "resources\views\ahli-gizi\partials\sidebar.blade.php"
call :hapus "resources\views\ahli-gizi\pasien\form.blade.php"
call :hapus "resources\views\ahli-gizi\pasien\index.blade.php"
call :hapus "resources\views\ahli-gizi\pasien\show.blade.php"
call :hapus "resources\views\ahli-gizi\profil.blade.php"
call :hapus "resources\views\ahli-gizi\riwayat\index.blade.php"
call :hapus "resources\views\ahli-gizi\riwayat\show.blade.php"
call :hapus "resources\views\ahligizi\konsultasi\detail-moora.blade.php"
call :hapus "resources\views\ahligizi\pasien\dashboard.blade.php"
call :hapus "resources\views\ahligizi\riwayat\index.blade.php"
call :hapus "resources\views\components\badge.blade.php"
call :hapus "resources\views\components\empty-state.blade.php"
call :hapus "resources\views\components\empty.blade.php"
call :hapus "resources\views\components\modal.blade.php"
call :hapus "resources\views\components\nutrient.blade.php"
call :hapus "resources\views\components\stat-card.blade.php"
call :hapus "resources\views\components\table.blade.php"
call :hapus "resources\views\components\textarea.blade.php"
call :hapus "resources\views\components\weight-box.blade.php"
call :hapus "resources\views\layouts\ahli-gizi.blade.php"
call :hapus "resources\views\operator\log-activity\index.blade.php"
call :hapus "resources\views\operator\log.blade.php"
call :hapus "resources\views\operator\menu\form.blade.php"
call :hapus "resources\views\operator\partials\diseases.blade.php"
call :hapus "resources\views\operator\partials\sidebar.blade.php"
call :hapus "resources\views\operator\penyakit\form.blade.php"
call :hapus "resources\views\operator\profil.blade.php"
call :hapus "resources\views\operator\user\form.blade.php"
call :hapus "resources\views\operator\user\index.blade.php"
call :hapus "resources\views\partials\bmi-skala.blade.php"
call :hapus "resources\views\partials\brand.blade.php"
call :hapus "resources\views\partials\head.blade.php"
call :hapus "resources\views\partials\kalori-skala.blade.php"
call :hapus "resources\views\partials\profil-form.blade.php"
call :hapus "resources\views\partials\sidebar-footer.blade.php"
call :hapus "resources\views\partials\topbar.blade.php"
call :hapus "tests\Unit\BatasGiziServiceTest.php"
echo.
echo Membersihkan folder kosong...
if exist "resources\views\ahli-gizi" rmdir /s /q "resources\views\ahli-gizi"
if exist "resources\views\operator\log-activity" rmdir /s /q "resources\views\operator\log-activity"
if exist "resources\views\operator\user" rmdir /s /q "resources\views\operator\user"
if exist "resources\views\operator\partials" rmdir /s /q "resources\views\operator\partials"
if exist "app\Http\Controllers\Admin" rmdir /s /q "app\Http\Controllers\Admin"
rmdir "resources\views\ahligizi\riwayat" 2>nul
echo.
echo Selesai. File lama yang terhapus: %JUMLAH%
echo.
where php >nul 2>nul
if %errorlevel%==0 (
    echo Membersihkan cache tampilan...
    php artisan optimize:clear >nul 2>nul
    php artisan view:clear >nul 2>nul
) else (
    echo PHP tidak ditemukan di PATH. Jalankan sendiri: php artisan optimize:clear
    echo Di XAMPP biasanya: C:\xampp\php\php.exe
)
echo.
echo Langkah berikutnya: nyalakan MySQL di XAMPP lalu jalankan migrasi.
set /p J=Jalankan "php artisan migrate" sekarang? (Y/N): 
if /i "%J%"=="Y" (
    php artisan migrate
    php artisan optimize:clear
    echo.
    echo Jika perlu tampilan baru, jalankan juga: npm run build
)
echo.
pause
exit /b 0

:hapus
if exist "%~1" (
    del /f /q "%~1" >nul 2>nul
    if not exist "%~1" (
        echo   dihapus : %~1
        set /a JUMLAH+=1
    ) else (
        echo   GAGAL   : %~1
    )
)
exit /b 0
