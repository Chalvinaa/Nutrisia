<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Revisi pascaseminar: kolom umur pada pasien dibuang. Umur adalah atribut turunan yang dihitung dari
 * tanggal_lahir (selalu mengikuti tanggal hari ini), sehingga menyimpannya hanya membuat data ganda.
 * Umur pada konsultasi tetap disimpan sebagai salinan riwayat (konsultasi.snap_umur).
 *
 * Syarat: setiap pasien harus punya tanggal_lahir. Bila ada yang kosong, migrasi dihentikan sebelum
 * mengubah apa pun agar umur lama tidak hilang.
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('pasien', 'umur')) {
            return;   // sudah dikonversi
        }

        $kosong = DB::table('pasien')->whereNull('tanggal_lahir')->count();
        if ($kosong > 0) {
            throw new RuntimeException("Migrasi dibatalkan sebelum mengubah apa pun. {$kosong} pasien belum memiliki tanggal lahir, sehingga umurnya tidak dapat dihitung. "
                .'Lengkapi tanggal lahir pasien tersebut (menu Data Pasien > Ubah), lalu ulangi migrasi.');
        }

        DB::statement('ALTER TABLE `pasien` MODIFY `tanggal_lahir` DATE NOT NULL');
        Schema::table('pasien', fn (Blueprint $t) => $t->dropColumn('umur'));
    }

    public function down(): void
    {
        Schema::table('pasien', fn (Blueprint $t) => $t->unsignedSmallInteger('umur')->default(0)->after('tanggal_lahir'));
        DB::statement('UPDATE `pasien` SET `umur` = TIMESTAMPDIFF(YEAR, `tanggal_lahir`, CURDATE())');
    }
};
