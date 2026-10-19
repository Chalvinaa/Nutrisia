<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Revisi pascaseminar: kunci utama tabel user adalah NIP (Nomor Induk Pegawai), bukan email.
 * Email tetap disimpan (unik) untuk login dan reset kata sandi. Kunci tamu konsultasi.email diganti konsultasi.nip.
 *
 * Akun yang sudah ada diberi NIP sementara berformat TEMP-0001, TEMP-0002, dst. Kepala Gizi perlu menggantinya
 * dengan NIP asli (18 digit) lewat menu Manajemen User > Ubah. Perubahan NIP ikut memperbarui riwayat konsultasi
 * (ON UPDATE CASCADE). Sesi login direset, sehingga semua pengguna perlu login ulang.
 */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('user', 'nip')) {
            return;   // sudah dikonversi
        }

        Schema::disableForeignKeyConstraints();

        Schema::table('user', fn (Blueprint $t) => $t->string('nip', 20)->nullable()->after('email'));
        $n = 0;
        foreach (DB::table('user')->orderBy('created_at')->orderBy('email')->get() as $u) {
            DB::table('user')->where('email', $u->email)->update(['nip' => sprintf('TEMP-%04d', ++$n)]);
        }

        Schema::table('konsultasi', fn (Blueprint $t) => $t->string('nip', 20)->nullable()->after('email'));
        DB::statement('UPDATE konsultasi k JOIN `user` u ON u.email = k.email SET k.nip = u.nip');

        Schema::table('konsultasi', fn (Blueprint $t) => $t->dropForeign(['email']));
        Schema::table('konsultasi', fn (Blueprint $t) => $t->dropColumn('email'));

        DB::statement('ALTER TABLE `user` MODIFY `nip` VARCHAR(20) NOT NULL');
        DB::statement('ALTER TABLE `konsultasi` MODIFY `nip` VARCHAR(20) NOT NULL');
        DB::statement('ALTER TABLE `user` DROP PRIMARY KEY, ADD PRIMARY KEY (`nip`), ADD UNIQUE `user_email_unique` (`email`)');

        Schema::table('konsultasi', fn (Blueprint $t) => $t->foreign('nip')->references('nip')->on('user')->cascadeOnUpdate()->cascadeOnDelete());

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->truncate();   // pengguna perlu login ulang
        }

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        throw new RuntimeException('Migrasi ini tidak dapat dibatalkan otomatis. Pulihkan dari cadangan database yang dibuat sebelum migrasi.');
    }
};
