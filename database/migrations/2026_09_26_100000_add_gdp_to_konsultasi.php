<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // GDP (Gula Darah Puasa, mg/dL): data klinis pasien SAAT konsultasi ini
        // dibuat. Disimpan per konsultasi (bukan di tabel pasien) karena nilainya
        // berubah tiap kunjungan, mengikuti pola snapshot berat/tinggi/aktivitas
        // di migrasi 2024_01_01_000010_add_snapshot_to_konsultasi_table.
        // Sekadar dicatat -> TIDAK dipakai NutritionService/MooraService.
        Schema::table('konsultasi', function (Blueprint $table) {
            $table->decimal('gdp', 6, 1)->after('snap_aktivitas'); // mg/dL, wajib diisi
        });
    }

    public function down(): void
    {
        Schema::table('konsultasi', function (Blueprint $table) {
            $table->dropColumn('gdp');
        });
    }
};
