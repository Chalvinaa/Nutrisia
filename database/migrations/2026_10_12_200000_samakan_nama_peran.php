<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Revisi pascaseminar: nilai peran di database disamakan dengan nama peran di sistem.
 *   operator  -> kepala_gizi
 *   ahli_gizi -> petugas_gizi
 *   keduanya  -> keduanya (tidak berubah)
 * Kolom user.role berupa ENUM, sehingga nilai baru ditambahkan dulu, data disalin, lalu nilai lama dibuang.
 */
return new class extends Migration {
    public function up(): void
    {
        $tipe = (string) DB::table('information_schema.columns')->whereRaw('table_schema = DATABASE()')
            ->where('table_name', 'user')->where('column_name', 'role')->value('column_type');
        if (str_contains($tipe, "'kepala_gizi'") && ! str_contains($tipe, "'operator'")) {
            return;   // sudah dikonversi
        }

        DB::statement("ALTER TABLE `user` MODIFY `role` ENUM('operator','ahli_gizi','keduanya','kepala_gizi','petugas_gizi') NOT NULL");
        DB::table('user')->where('role', 'operator')->update(['role' => 'kepala_gizi']);
        DB::table('user')->where('role', 'ahli_gizi')->update(['role' => 'petugas_gizi']);
        DB::statement("ALTER TABLE `user` MODIFY `role` ENUM('kepala_gizi','petugas_gizi','keduanya') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE `user` MODIFY `role` ENUM('operator','ahli_gizi','keduanya','kepala_gizi','petugas_gizi') NOT NULL");
        DB::table('user')->where('role', 'kepala_gizi')->update(['role' => 'operator']);
        DB::table('user')->where('role', 'petugas_gizi')->update(['role' => 'ahli_gizi']);
        DB::statement("ALTER TABLE `user` MODIFY `role` ENUM('operator','ahli_gizi','keduanya') NOT NULL");
    }
};
