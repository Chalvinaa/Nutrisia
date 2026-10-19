<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\{Schema, DB};

/**
 * Menyesuaikan nilai awal pembagian kalori dengan Tabel 4.5 naskah:
 * selingan pagi 10% -> 12,5% dan selingan sore 15% -> 12,5%.
 * Hanya dijalankan jika nilainya MASIH nilai bawaan lama (10 dan 15),
 * sehingga perubahan yang sudah dibuat Operator tidak tertimpa.
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('pembagian_makan')) return;

        $pagi = DB::table('pembagian_makan')->where('waktu_makan', 'selingan-siang')->value('persentase');
        $sore = DB::table('pembagian_makan')->where('waktu_makan', 'selingan-sore')->value('persentase');

        if ($pagi !== null && $sore !== null && (float) $pagi === 10.0 && (float) $sore === 15.0) {
            DB::table('pembagian_makan')->where('waktu_makan', 'selingan-siang')->update(['persentase' => 12.5, 'updated_at' => now()]);
            DB::table('pembagian_makan')->where('waktu_makan', 'selingan-sore')->update(['persentase' => 12.5, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        $pagi = DB::table('pembagian_makan')->where('waktu_makan', 'selingan-siang')->value('persentase');
        $sore = DB::table('pembagian_makan')->where('waktu_makan', 'selingan-sore')->value('persentase');
        if ($pagi !== null && $sore !== null && (float) $pagi === 12.5 && (float) $sore === 12.5) {
            DB::table('pembagian_makan')->where('waktu_makan', 'selingan-siang')->update(['persentase' => 10, 'updated_at' => now()]);
            DB::table('pembagian_makan')->where('waktu_makan', 'selingan-sore')->update(['persentase' => 15, 'updated_at' => now()]);
        }
    }
};
