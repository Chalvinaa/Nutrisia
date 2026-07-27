<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Snapshot data fisik pasien PADA SAAT konsultasi dibuat.
        // Tujuannya: tiap konsultasi menjadi rekaman mandiri. Bila data pasien
        // (mis. berat badan) diperbarui pada konsultasi berikutnya, riwayat
        // konsultasi lama tetap menampilkan angka yang dipakai saat itu.
        // Nullable agar baris konsultasi lama (sebelum kolom ini ada) tetap valid.
        Schema::table('konsultasi', function (Blueprint $table) {
            $table->enum('snap_jenis_kelamin', ['L', 'P'])->nullable()->after('penyakit_id');
            $table->unsignedSmallInteger('snap_umur')->nullable()->after('snap_jenis_kelamin');
            $table->decimal('snap_berat_badan', 5, 2)->nullable()->after('snap_umur');
            $table->decimal('snap_tinggi_badan', 5, 2)->nullable()->after('snap_berat_badan');
            $table->string('snap_aktivitas')->nullable()->after('snap_tinggi_badan');
        });
    }

    public function down(): void
    {
        Schema::table('konsultasi', function (Blueprint $table) {
            $table->dropColumn([
                'snap_jenis_kelamin', 'snap_umur', 'snap_berat_badan',
                'snap_tinggi_badan', 'snap_aktivitas',
            ]);
        });
    }
};
