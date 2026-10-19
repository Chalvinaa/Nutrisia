<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Revisi pascaseminar: tidak memakai ID auto increment, dan nama tabel/kolom disamakan dengan ERD.
 *
 * Tabel yang sudah punya data unik memakai data itu sebagai kunci utama (ID angka dibuang):
 *   pasien -> nik | menu -> id_menu | kriteria -> id_kriteria | waktu_makan -> waktu_makan | user -> email
 * Tabel tanpa data unik alami memakai KODE buatan (bukan auto increment):
 *   penyakit_penyerta -> id_penyakit (slug dari nama) | konsultasi -> id_konsultasi (KS-YYYYMMDD-NNN)
 * Tabel penghubung memakai kunci gabungan tanpa ID:
 *   bobot (id_penyakit + id_kriteria) | konsultasi_menu (id_konsultasi + id_menu)
 *   perhitungan_moora (id_konsultasi + id_menu + id_kriteria)
 * Nama tabel: users -> user, penyakit -> penyakit_penyerta, bobot_kriteria -> bobot,
 *             pembagian_makan -> waktu_makan, moora -> perhitungan_moora.
 *
 * Seluruh data lama dipindahkan, bukan dihapus. Lakukan cadangan database sebelum menjalankan.
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('penyakit') || ! Schema::hasColumn('penyakit', 'id')) {
            return;   // sudah dikonversi
        }

        $this->periksaSebelumMigrasi();

        Schema::disableForeignKeyConstraints();

        // ---------------------------------------------------------------- 1. kode buatan
        // Kode lama pada kriteria dan menu menjadi id_kriteria dan id_menu
        DB::statement('ALTER TABLE `kriteria` CHANGE `kode` `id_kriteria` VARCHAR(50) NOT NULL');
        DB::statement('ALTER TABLE `menu` CHANGE `kode` `id_menu` VARCHAR(20) NULL');

        Schema::table('penyakit', fn (Blueprint $t) => $t->string('id_penyakit', 80)->nullable()->after('id'));
        $dipakai = [];
        foreach (DB::table('penyakit')->orderBy('id')->get() as $p) {
            $dasar = Str::slug(str_replace('/', ' ', $p->nama)) ?: 'penyakit';
            $kode = $dasar; $n = 2;
            while (in_array($kode, $dipakai, true)) { $kode = $dasar.'-'.$n++; }
            $dipakai[] = $kode;
            DB::table('penyakit')->where('id', $p->id)->update(['id_penyakit' => $kode]);
        }

        Schema::table('konsultasi', fn (Blueprint $t) => $t->string('id_konsultasi', 30)->nullable()->after('id'));
        $perHari = [];
        foreach (DB::table('konsultasi')->orderBy('created_at')->orderBy('id')->get() as $k) {
            $hari = date('Ymd', strtotime((string) $k->created_at));
            $perHari[$hari] = ($perHari[$hari] ?? 0) + 1;
            DB::table('konsultasi')->where('id', $k->id)->update(['id_konsultasi' => sprintf('KS-%s-%03d', $hari, $perHari[$hari])]);
        }

        // Kode menu harus lengkap dan unik (kode lama dipertahankan)
        $adaKode = []; $urut = [];
        foreach (DB::table('menu')->orderBy('id')->get() as $m) {
            $kode = $m->id_menu;
            if (! $kode || isset($adaKode[$kode])) {
                $prefix = DB::table('pembagian_makan')->where('waktu_makan', $m->waktu_makan)->value('kode_prefix') ?: 'MX';
                $urut[$prefix] = $urut[$prefix] ?? 0;
                do { $kode = $prefix.(++$urut[$prefix]); } while (isset($adaKode[$kode]) || DB::table('menu')->where('id_menu', $kode)->exists());
                DB::table('menu')->where('id', $m->id)->update(['id_menu' => $kode]);
            }
            $adaKode[$kode] = true;
        }

        // Urutan kriteria sebelumnya mengikuti ID; sekarang disimpan eksplisit
        Schema::table('kriteria', fn (Blueprint $t) => $t->unsignedSmallInteger('urutan')->default(0)->after('tipe'));
        DB::statement('UPDATE kriteria SET urutan = id');

        // ---------------------------------------------------------------- 2. kolom kunci baru pada tabel anak
        Schema::table('pasien', fn (Blueprint $t) => $t->string('id_penyakit', 80)->nullable()->after('penyakit_id'));
        Schema::table('konsultasi', function (Blueprint $t) {
            $t->string('nik', 16)->nullable()->after('pasien_id');
            $t->string('email', 191)->nullable()->after('user_id');
            $t->string('id_penyakit', 80)->nullable()->after('penyakit_id');
        });
        Schema::table('bobot_kriteria', function (Blueprint $t) {
            $t->string('id_penyakit', 80)->nullable()->after('penyakit_id');
            $t->string('id_kriteria', 50)->nullable()->after('kriteria_id');
        });
        Schema::table('konsultasi_menu', function (Blueprint $t) {
            $t->string('id_konsultasi', 30)->nullable()->after('konsultasi_id');
            $t->string('id_menu', 20)->nullable()->after('menu_id');
        });
        Schema::table('moora', function (Blueprint $t) {
            $t->string('id_konsultasi', 30)->nullable()->after('konsultasi_id');
            $t->string('id_menu', 20)->nullable()->after('menu_id');
            $t->string('id_kriteria', 50)->nullable()->after('kriteria_id');
        });

        DB::statement('UPDATE pasien x JOIN penyakit y ON y.id = x.penyakit_id SET x.id_penyakit = y.id_penyakit');
        DB::statement('UPDATE konsultasi x JOIN pasien y ON y.id = x.pasien_id SET x.nik = y.nik');
        DB::statement('UPDATE konsultasi x JOIN users y ON y.id = x.user_id SET x.email = y.email');
        DB::statement('UPDATE konsultasi x JOIN penyakit y ON y.id = x.penyakit_id SET x.id_penyakit = y.id_penyakit');
        DB::statement('UPDATE bobot_kriteria x JOIN penyakit y ON y.id = x.penyakit_id SET x.id_penyakit = y.id_penyakit');
        DB::statement('UPDATE bobot_kriteria x JOIN kriteria y ON y.id = x.kriteria_id SET x.id_kriteria = y.id_kriteria');
        DB::statement('UPDATE konsultasi_menu x JOIN konsultasi y ON y.id = x.konsultasi_id SET x.id_konsultasi = y.id_konsultasi');
        DB::statement('UPDATE konsultasi_menu x JOIN menu y ON y.id = x.menu_id SET x.id_menu = y.id_menu');
        DB::statement('UPDATE moora x JOIN konsultasi y ON y.id = x.konsultasi_id SET x.id_konsultasi = y.id_konsultasi');
        DB::statement('UPDATE moora x JOIN menu y ON y.id = x.menu_id SET x.id_menu = y.id_menu');
        DB::statement('UPDATE moora x JOIN kriteria y ON y.id = x.kriteria_id SET x.id_kriteria = y.id_kriteria');

        // ---------------------------------------------------------------- 3. lepas relasi dan kolom ID lama
        $lepas = fn (string $tabel, array $kolom) => Schema::table($tabel, function (Blueprint $t) use ($kolom) {
            foreach ($kolom as $k) { $t->dropForeign([$k]); }
        });
        $lepas('pasien', ['penyakit_id']);
        $lepas('konsultasi', ['pasien_id', 'user_id', 'penyakit_id']);
        $lepas('bobot_kriteria', ['penyakit_id', 'kriteria_id']);
        $lepas('konsultasi_menu', ['konsultasi_id', 'menu_id']);
        $lepas('moora', ['konsultasi_id', 'menu_id', 'kriteria_id']);
        try { Schema::table('bobot_kriteria', fn (Blueprint $t) => $t->dropUnique(['penyakit_id', 'kriteria_id'])); } catch (\Throwable $e) {}

        Schema::table('pasien', fn (Blueprint $t) => $t->dropColumn('penyakit_id'));
        Schema::table('konsultasi', fn (Blueprint $t) => $t->dropColumn(['pasien_id', 'user_id', 'penyakit_id']));
        Schema::table('bobot_kriteria', fn (Blueprint $t) => $t->dropColumn(['penyakit_id', 'kriteria_id']));
        Schema::table('konsultasi_menu', fn (Blueprint $t) => $t->dropColumn(['konsultasi_id', 'menu_id']));
        Schema::table('moora', fn (Blueprint $t) => $t->dropColumn(['konsultasi_id', 'menu_id', 'kriteria_id']));

        // ---------------------------------------------------------------- 4. kunci utama baru (ID dibuang)
        foreach (['pasien_nik_unique' => 'pasien', 'kriteria_kode_unique' => 'kriteria',
                  'pembagian_makan_waktu_makan_unique' => 'pembagian_makan', 'users_email_unique' => 'users'] as $idx => $tabel) {
            try { DB::statement("ALTER TABLE `{$tabel}` DROP INDEX `{$idx}`"); } catch (\Throwable $e) {}
        }
        $ganti = function (string $tabel, array $ubahKolom, string $kunci) {
            foreach ($ubahKolom as $definisi) { DB::statement("ALTER TABLE `{$tabel}` MODIFY {$definisi}"); }
            DB::statement("ALTER TABLE `{$tabel}` MODIFY `id` BIGINT UNSIGNED NOT NULL");
            DB::statement("ALTER TABLE `{$tabel}` DROP PRIMARY KEY, ADD PRIMARY KEY ({$kunci})");
            DB::statement("ALTER TABLE `{$tabel}` DROP COLUMN `id`");
        };
        $ganti('pasien',          ['`nik` VARCHAR(16) NOT NULL'],                '`nik`');
        $ganti('menu',            ['`id_menu` VARCHAR(20) NOT NULL'],            '`id_menu`');
        $ganti('kriteria',        [],                                            '`id_kriteria`');
        $ganti('pembagian_makan', ['`waktu_makan` VARCHAR(50) NOT NULL'],        '`waktu_makan`');
        $ganti('users',           ['`email` VARCHAR(191) NOT NULL'],             '`email`');
        $ganti('penyakit',        ['`id_penyakit` VARCHAR(80) NOT NULL'],        '`id_penyakit`');
        $ganti('konsultasi',      ['`id_konsultasi` VARCHAR(30) NOT NULL'],      '`id_konsultasi`');
        $ganti('bobot_kriteria',  ['`id_penyakit` VARCHAR(80) NOT NULL', '`id_kriteria` VARCHAR(50) NOT NULL'], '`id_penyakit`, `id_kriteria`');
        $ganti('konsultasi_menu', ['`id_konsultasi` VARCHAR(30) NOT NULL', '`id_menu` VARCHAR(20) NOT NULL'], '`id_konsultasi`, `id_menu`');
        $ganti('moora',           ['`id_konsultasi` VARCHAR(30) NOT NULL', '`id_menu` VARCHAR(20) NOT NULL', '`id_kriteria` VARCHAR(50) NOT NULL'],
                                   '`id_konsultasi`, `id_menu`, `id_kriteria`');
        DB::statement('ALTER TABLE `konsultasi` MODIFY `nik` VARCHAR(16) NOT NULL, MODIFY `email` VARCHAR(191) NOT NULL');

        // ---------------------------------------------------------------- 5. relasi baru (ikut berubah bila kunci diubah)
        Schema::table('pasien', fn (Blueprint $t) => $t->foreign('id_penyakit')->references('id_penyakit')->on('penyakit')->cascadeOnUpdate()->nullOnDelete());
        Schema::table('konsultasi', function (Blueprint $t) {
            $t->foreign('nik')->references('nik')->on('pasien')->cascadeOnUpdate()->cascadeOnDelete();
            $t->foreign('email')->references('email')->on('users')->cascadeOnUpdate()->cascadeOnDelete();
            $t->foreign('id_penyakit')->references('id_penyakit')->on('penyakit')->cascadeOnUpdate()->nullOnDelete();
        });
        Schema::table('bobot_kriteria', function (Blueprint $t) {
            $t->foreign('id_penyakit')->references('id_penyakit')->on('penyakit')->cascadeOnUpdate()->cascadeOnDelete();
            $t->foreign('id_kriteria')->references('id_kriteria')->on('kriteria')->cascadeOnUpdate()->cascadeOnDelete();
        });
        Schema::table('konsultasi_menu', function (Blueprint $t) {
            $t->foreign('id_konsultasi')->references('id_konsultasi')->on('konsultasi')->cascadeOnUpdate()->cascadeOnDelete();
            $t->foreign('id_menu')->references('id_menu')->on('menu')->cascadeOnUpdate()->cascadeOnDelete();
        });
        Schema::table('moora', function (Blueprint $t) {
            $t->foreign('id_konsultasi')->references('id_konsultasi')->on('konsultasi')->cascadeOnUpdate()->cascadeOnDelete();
            $t->foreign('id_menu')->references('id_menu')->on('menu')->cascadeOnUpdate()->cascadeOnDelete();
            $t->foreign('id_kriteria')->references('id_kriteria')->on('kriteria')->cascadeOnUpdate()->cascadeOnDelete();
        });
        // Menu.waktu_makan menjadi relasi sungguhan ke pembagian_makan (hanya bila tidak ada data yatim)
        $yatim = DB::table('menu')->whereNotIn('waktu_makan', DB::table('pembagian_makan')->select('waktu_makan'))->count();
        if ($yatim === 0) {
            Schema::table('menu', fn (Blueprint $t) => $t->foreign('waktu_makan')->references('waktu_makan')->on('pembagian_makan')->cascadeOnUpdate()->restrictOnDelete());
        }

        // ---------------------------------------------------------------- 6. sesi login memakai email, bukan angka
        if (Schema::hasTable('sessions')) {
            DB::statement('ALTER TABLE `sessions` MODIFY `user_id` VARCHAR(191) NULL');
            DB::table('sessions')->truncate();   // pengguna perlu login ulang
        }

        // ---------------------------------------------------------------- 7. nama tabel disamakan dengan ERD
        Schema::rename('users', 'user');
        Schema::rename('penyakit', 'penyakit_penyerta');
        Schema::rename('bobot_kriteria', 'bobot');
        Schema::rename('pembagian_makan', 'waktu_makan');
        Schema::rename('moora', 'perhitungan_moora');

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Pemeriksaan awal: migrasi dihentikan SEBELUM ada perubahan bila data tidak memenuhi syarat
     * (perubahan struktur MySQL tidak dapat dibatalkan otomatis).
     */
    private function periksaSebelumMigrasi(): void
    {
        $masalah = [];

        $nikKosong = DB::table('pasien')->where(fn ($q) => $q->whereNull('nik')->orWhere('nik', ''))->count();
        if ($nikKosong > 0) $masalah[] = "{$nikKosong} pasien belum memiliki NIK (NIK wajib karena menjadi kunci utama). Lengkapi NIK-nya terlebih dahulu.";
        $nikPanjang = DB::table('pasien')->whereRaw('CHAR_LENGTH(nik) > 16')->count();
        if ($nikPanjang > 0) $masalah[] = "{$nikPanjang} pasien memiliki NIK lebih dari 16 karakter.";
        if (DB::table('users')->where(fn ($q) => $q->whereNull('email')->orWhere('email', ''))->count() > 0) $masalah[] = 'Ada user tanpa email.';
        if (DB::table('kriteria')->where(fn ($q) => $q->whereNull('kode')->orWhere('kode', ''))->count() > 0) $masalah[] = 'Ada kriteria tanpa kode.';
        if (DB::table('pembagian_makan')->where(fn ($q) => $q->whereNull('waktu_makan')->orWhere('waktu_makan', ''))->count() > 0) $masalah[] = 'Ada waktu makan tanpa kode.';

        $dup = DB::table('konsultasi_menu')->select('konsultasi_id', 'menu_id')->groupBy('konsultasi_id', 'menu_id')->havingRaw('COUNT(*) > 1')->count();
        if ($dup > 0) $masalah[] = "{$dup} pasangan konsultasi+menu ganda pada hasil rekomendasi.";
        $dup = DB::table('moora')->select('konsultasi_id', 'menu_id', 'kriteria_id')->groupBy('konsultasi_id', 'menu_id', 'kriteria_id')->havingRaw('COUNT(*) > 1')->count();
        if ($dup > 0) $masalah[] = "{$dup} kombinasi konsultasi+menu+kriteria ganda pada detail MOORA.";

        if ($masalah) {
            throw new RuntimeException("Migrasi dibatalkan sebelum mengubah apa pun. Perbaiki data berikut lalu ulangi:\n - ".implode("\n - ", $masalah));
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Migrasi ini tidak dapat dibatalkan otomatis. Pulihkan dari cadangan database yang dibuat sebelum migrasi.');
    }
};
