<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Revisi pascaseminar: konsultasi.snap_umur diganti snap_tanggal_lahir, sejajar dengan kolom snap_* lain
 * yang meniru kolom pada tabel pasien (jenis_kelamin, tanggal_lahir, berat_badan, tinggi_badan, aktivitas).
 * Umur pada konsultasi dihitung dari snap_tanggal_lahir dan tanggal konsultasi dibuat (bukan dari hari ini),
 * sehingga umur riwayat tidak ikut bertambah dan tidak berubah bila tanggal lahir pasien dikoreksi kemudian.
 *
 * Pemeriksaan awal: umur lama (snap_umur) harus sama dengan umur hasil hitungan dari tanggal lahir pasien
 * pada tanggal konsultasi. Bila ada yang berbeda (mis. tanggal lahir pernah dikoreksi), migrasi dihentikan
 * sebelum mengubah apa pun agar umur riwayat tidak berubah diam-diam.
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('konsultasi', 'snap_umur')) {
            return;   // sudah dikonversi
        }

        $beda = DB::table('konsultasi as k')
            ->join('pasien as p', 'p.nik', '=', 'k.nik')
            ->whereNotNull('k.snap_umur')
            ->whereRaw('TIMESTAMPDIFF(YEAR, p.tanggal_lahir, DATE(k.created_at)) <> k.snap_umur')
            ->count();
        if ($beda > 0) {
            throw new RuntimeException("Migrasi dibatalkan sebelum mengubah apa pun. {$beda} konsultasi memiliki umur tersimpan yang tidak sama dengan hitungan dari tanggal lahir pasien "
                .'pada tanggal konsultasi (kemungkinan tanggal lahir pasien pernah dikoreksi). Periksa data tersebut lalu ulangi migrasi.');
        }

        Schema::table('konsultasi', fn (Blueprint $t) => $t->date('snap_tanggal_lahir')->nullable()->after('snap_jenis_kelamin'));
        DB::statement('UPDATE `konsultasi` k JOIN `pasien` p ON p.nik = k.nik SET k.snap_tanggal_lahir = p.tanggal_lahir');
        DB::statement('ALTER TABLE `konsultasi` MODIFY `snap_tanggal_lahir` DATE NOT NULL');
        Schema::table('konsultasi', fn (Blueprint $t) => $t->dropColumn('snap_umur'));
    }

    public function down(): void
    {
        Schema::table('konsultasi', fn (Blueprint $t) => $t->unsignedSmallInteger('snap_umur')->nullable()->after('snap_jenis_kelamin'));
        DB::statement('UPDATE `konsultasi` SET `snap_umur` = TIMESTAMPDIFF(YEAR, `snap_tanggal_lahir`, DATE(`created_at`))');
        Schema::table('konsultasi', fn (Blueprint $t) => $t->dropColumn('snap_tanggal_lahir'));
    }
};
