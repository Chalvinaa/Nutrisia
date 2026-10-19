<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Revisi pascaseminar: tulisan "Sarapan" diganti "Makan Pagi" pada seluruh tampilan sistem.
 * Label waktu makan tersimpan di tabel waktu_makan (dibaca oleh tab menu, hasil rekomendasi, riwayat, cetak,
 * laporan, dan nama berkas unduhan Excel), sehingga cukup label waktu makan "pagi" yang diperbarui.
 * Hanya label yang masih bernilai tepat "Sarapan" yang diganti; label yang sudah diubah sendiri tidak disentuh.
 */
return new class extends Migration {
    public function up(): void
    {
        DB::table('waktu_makan')->where('waktu_makan', 'pagi')->where('label', 'Sarapan')
            ->update(['label' => 'Makan Pagi', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('waktu_makan')->where('waktu_makan', 'pagi')->where('label', 'Makan Pagi')
            ->update(['label' => 'Sarapan', 'updated_at' => now()]);
    }
};
