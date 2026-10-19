<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Revisi pascaseminar:
 *  A. Tiga tabel penghubung memperoleh kunci utama sendiri (kode buatan, bukan auto increment), dan kolom yang
 *     sebelumnya membentuk kunci gabungan menjadi kunci tamu biasa (pasangannya tetap dijaga unik):
 *       bobot             -> id_bobot              (BB-0001)   unik: id_penyakit + id_kriteria
 *       konsultasi_menu   -> id_konsultasi_menu    (KM-000001) unik: id_konsultasi + id_menu
 *       perhitungan_moora -> id_perhitungan_moora  (PM-000001) unik: id_konsultasi + id_menu + id_kriteria
 *  B. Kunci utama pasien adalah no_erm (Nomor RME / Rekam Medis Elektronik), bukan nik. NIK tetap ada sebagai kolom biasa yang unik.
 *     konsultasi.nik diganti konsultasi.no_erm.
 *     Pasien yang sudah ada diberi No. RME SEMENTARA (TEMP-RME-0001, ...) dan perlu diganti dengan No. ERM asli
 *     lewat menu Data Pasien > Ubah; riwayat konsultasinya ikut diperbarui otomatis (ON UPDATE CASCADE).
 */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('bobot', 'id_bobot')) {
            return;   // sudah dikonversi
        }

        Schema::disableForeignKeyConstraints();

        // ------------------------------------------------------------ A. kunci utama sendiri
        $this->pkSendiri('bobot', 'id_bobot', 'BB-', 4, ['id_penyakit', 'id_kriteria'], 'bobot_penyakit_kriteria_unique');
        $this->pkSendiri('konsultasi_menu', 'id_konsultasi_menu', 'KM-', 6, ['id_konsultasi', 'id_menu'], 'konsultasi_menu_konsultasi_menu_unique');
        $this->pkSendiri('perhitungan_moora', 'id_perhitungan_moora', 'PM-', 6, ['id_konsultasi', 'id_menu', 'id_kriteria'], 'perhitungan_moora_konsultasi_menu_kriteria_unique');

        // ------------------------------------------------------------ B. no_erm menjadi kunci utama pasien
        Schema::table('pasien', fn (Blueprint $t) => $t->string('no_erm', 20)->nullable()->after('nik'));
        $n = 0;
        foreach (DB::table('pasien')->orderBy('created_at')->orderBy('nik')->get() as $p) {
            DB::table('pasien')->where('nik', $p->nik)->update(['no_erm' => sprintf('TEMP-RME-%04d', ++$n)]);
        }

        Schema::table('konsultasi', fn (Blueprint $t) => $t->string('no_erm', 20)->nullable()->after('nik'));
        DB::statement('UPDATE `konsultasi` k JOIN `pasien` p ON p.nik = k.nik SET k.no_erm = p.no_erm');

        Schema::table('konsultasi', fn (Blueprint $t) => $t->dropForeign(['nik']));
        Schema::table('konsultasi', fn (Blueprint $t) => $t->dropColumn('nik'));

        DB::statement('ALTER TABLE `pasien` MODIFY `no_erm` VARCHAR(20) NOT NULL');
        DB::statement('ALTER TABLE `konsultasi` MODIFY `no_erm` VARCHAR(20) NOT NULL');
        DB::statement('ALTER TABLE `pasien` DROP PRIMARY KEY, ADD PRIMARY KEY (`no_erm`), ADD UNIQUE KEY `pasien_nik_unique` (`nik`)');

        Schema::table('konsultasi', fn (Blueprint $t) => $t->foreign('no_erm')->references('no_erm')->on('pasien')->cascadeOnUpdate()->cascadeOnDelete());

        Schema::enableForeignKeyConstraints();
    }

    /** Tambahkan kunci utama sendiri dan jadikan pasangan kolom lama sebagai indeks unik. */
    private function pkSendiri(string $tabel, string $kolom, string $prefix, int $lebar, array $pasangan, string $namaUnik): void
    {
        $panjang = strlen($prefix) + $lebar;
        DB::statement("ALTER TABLE `{$tabel}` ADD `{$kolom}` VARCHAR({$panjang}) NULL FIRST");

        $query = DB::table($tabel)->select($pasangan);
        foreach ($pasangan as $c) { $query->orderBy($c); }
        $n = 0;
        foreach ($query->get() as $r) {
            $where = [];
            foreach ($pasangan as $c) { $where[$c] = $r->$c; }
            DB::table($tabel)->where($where)->update([$kolom => $prefix.str_pad((string) ++$n, $lebar, '0', STR_PAD_LEFT)]);
        }

        DB::statement("ALTER TABLE `{$tabel}` MODIFY `{$kolom}` VARCHAR({$panjang}) NOT NULL");
        $kolomUnik = '`'.implode('`, `', $pasangan).'`';
        DB::statement("ALTER TABLE `{$tabel}` DROP PRIMARY KEY, ADD PRIMARY KEY (`{$kolom}`), ADD UNIQUE KEY `{$namaUnik}` ({$kolomUnik})");
    }

    public function down(): void
    {
        throw new RuntimeException('Migrasi ini tidak dapat dibatalkan otomatis. Pulihkan dari cadangan database yang dibuat sebelum migrasi.');
    }
};
