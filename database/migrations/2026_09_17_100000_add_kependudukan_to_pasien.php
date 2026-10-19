<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // NIK dibuat NULLABLE di level database (bukan NOT NULL) supaya:
        // - baris pasien lama yang belum punya NIK tidak menabrak UNIQUE index
        //   (MySQL mengizinkan banyak NULL pada kolom UNIQUE, beda dengan '').
        // - "wajib diisi" untuk pasien baru tetap ditegakkan di level validasi
        //   form/import (lihat PasienController::rules()), bukan di database.
        //
        // Setiap langkah dijaga idempoten (aman dijalankan ulang) karena
        // percobaan migrate sebelumnya bisa saja sudah menambahkan sebagian
        // kolom sebelum gagal di step UNIQUE index.
        Schema::table('pasien', function (Blueprint $table) {
            if (! Schema::hasColumn('pasien', 'nik')) {
                $table->string('nik', 16)->nullable()->after('nama');
            }
            if (! Schema::hasColumn('pasien', 'alamat')) {
                $table->string('alamat', 255)->nullable()->after('penyakit_id');
            }
            if (! Schema::hasColumn('pasien', 'rt')) {
                $table->string('rt', 3)->nullable()->after('alamat');
            }
            if (! Schema::hasColumn('pasien', 'rw')) {
                $table->string('rw', 3)->nullable()->after('rt');
            }
            if (! Schema::hasColumn('pasien', 'kelurahan')) {
                $table->string('kelurahan', 100)->nullable()->after('rw');
            }
            if (! Schema::hasColumn('pasien', 'kecamatan')) {
                $table->string('kecamatan', 100)->nullable()->after('kelurahan');
            }
        });

        // Kalau kolom `nik` sudah sempat terbentuk dari percobaan migrate yang
        // gagal sebelumnya (versi lama, tanpa ->nullable()), paksa jadi nullable
        // di sini juga — supaya baris '' berikutnya bisa dikosongkan (NULL).
        if (Schema::hasColumn('pasien', 'nik')) {
            Schema::table('pasien', function (Blueprint $table) {
                $table->string('nik', 16)->nullable()->change();
            });
        }

        // Bersihkan sisa NIK '' (string kosong) dari percobaan migrate yang
        // gagal sebelumnya, ubah jadi NULL supaya tidak menabrak UNIQUE index.
        DB::table('pasien')->where('nik', '')->update(['nik' => null]);

        $sudahAdaIndex = collect(Schema::getIndexes('pasien'))
            ->pluck('name')->contains('pasien_nik_unique');

        if (! $sudahAdaIndex) {
            Schema::table('pasien', function (Blueprint $table) {
                $table->unique('nik');
            });
        }
    }

    public function down(): void
    {
        Schema::table('pasien', function (Blueprint $table) {
            $table->dropUnique(['nik']);
            $table->dropColumn(['nik', 'alamat', 'rt', 'rw', 'kelurahan', 'kecamatan']);
        });
    }
};
