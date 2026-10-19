<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Revisi: No. RME berformat TEPAT 8 digit angka (disimpan apa adanya sebagai teks, nol di depan dipertahankan,
 * mis. 00084731). Kolom pasien.no_erm dan konsultasi.no_erm menjadi VARCHAR(8). Data lama yang sudah ada dengan
 * 1-7 digit tidak diubah oleh migrasi; nomor itu perlu dilengkapi menjadi 8 digit saat datanya diubah berikutnya.
 *
 * Nomor sementara lama (TEMP-RME-0003 / TEMP-ERM-0003, 13 karakter) tidak muat, sehingga diganti T0000003
 * (huruf T + 7 digit; tetap ditandai "belum diisi" dan perlu diganti nomor asli). Riwayat konsultasi ikut
 * berpindah otomatis (ON UPDATE CASCADE). Migrasi berhenti sebelum mengubah apa pun bila ada No. RME yang
 * bukan angka 1-8 digit (selain nomor sementara).
 */
return new class extends Migration {
    public function up(): void
    {
        $panjang = (int) DB::table('information_schema.columns')->whereRaw('table_schema = DATABASE()')
            ->where('table_name', 'pasien')->where('column_name', 'no_erm')->value('character_maximum_length');
        if ($panjang === 8) {
            return;   // sudah dikonversi
        }

        // ---- pemeriksaan data sebelum mengubah apa pun
        $bermasalah = [];
        foreach (DB::table('pasien')->pluck('no_erm') as $nilai) {
            if (preg_match('/^TEMP-(?:RME|ERM)-\d{1,4}$/', $nilai) === 1 || preg_match('/^\d{1,8}$/', $nilai) === 1) {
                continue;
            }
            $bermasalah[] = $nilai;
        }
        if ($bermasalah) {
            throw new RuntimeException('Migrasi dibatalkan sebelum mengubah apa pun. No. RME berikut bukan angka 1 sampai 8 digit: '
                .implode(', ', array_slice($bermasalah, 0, 20)).(count($bermasalah) > 20 ? ', ...' : '')
                .'. Perbaiki lewat Data Pasien > Ubah, lalu ulangi migrasi.');
        }

        // ---- nomor sementara menjadi format 8 karakter (riwayat konsultasi ikut pindah lewat ON UPDATE CASCADE)
        foreach (DB::table('pasien')->where('no_erm', 'like', 'TEMP-%')->orderBy('no_erm')->pluck('no_erm') as $lama) {
            if (preg_match('/^TEMP-(?:RME|ERM)-(\d{1,4})$/', $lama, $m)) {
                DB::table('pasien')->where('no_erm', $lama)->update(['no_erm' => 'T'.str_pad($m[1], 7, '0', STR_PAD_LEFT)]);
            }
        }

        // ---- ubah ukuran: relasi dilepas dulu karena kolom kunci dan kunci tamu diubah bersamaan
        Schema::table('konsultasi', fn (Blueprint $t) => $t->dropForeign(['no_erm']));
        DB::statement('ALTER TABLE `pasien` MODIFY `no_erm` VARCHAR(8) NOT NULL');
        DB::statement('ALTER TABLE `konsultasi` MODIFY `no_erm` VARCHAR(8) NOT NULL');
        Schema::table('konsultasi', fn (Blueprint $t) => $t->foreign('no_erm')->references('no_erm')->on('pasien')->cascadeOnUpdate()->cascadeOnDelete());
    }

    public function down(): void
    {
        throw new RuntimeException('Migrasi ini tidak dapat dibatalkan otomatis. Pulihkan dari cadangan database yang dibuat sebelum migrasi.');
    }
};
