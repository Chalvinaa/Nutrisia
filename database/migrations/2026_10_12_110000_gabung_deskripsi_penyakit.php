<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Revisi pascaseminar: deskripsi_singkat dan deskripsi digabung menjadi satu kolom (deskripsi).
 * deskripsi_singkat hanya salinan terpotong (60 karakter) dari deskripsi untuk daftar kartu penyakit,
 * sehingga redundan. Daftar kini memotong teks deskripsi saat ditampilkan.
 *
 * Penyakit yang hanya memiliki deskripsi singkat (mis. data bawaan) tidak kehilangan teksnya:
 * isinya disalin ke deskripsi sebelum kolom lama dibuang.
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('penyakit_penyerta', 'deskripsi_singkat')) {
            return;
        }
        DB::table('penyakit_penyerta')
            ->where(fn ($q) => $q->whereNull('deskripsi')->orWhere('deskripsi', ''))
            ->whereNotNull('deskripsi_singkat')
            ->update(['deskripsi' => DB::raw('deskripsi_singkat')]);

        Schema::table('penyakit_penyerta', fn (Blueprint $t) => $t->dropColumn('deskripsi_singkat'));
    }

    public function down(): void
    {
        Schema::table('penyakit_penyerta', fn (Blueprint $t) => $t->string('deskripsi_singkat')->nullable()->after('nama'));
        DB::table('penyakit_penyerta')->update(['deskripsi_singkat' => DB::raw('LEFT(deskripsi, 60)')]);
    }
};
