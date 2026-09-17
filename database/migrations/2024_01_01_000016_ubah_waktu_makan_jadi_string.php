<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Mengubah kolom waktu_makan dari ENUM (5 nilai tetap) menjadi VARCHAR
 * agar mendukung waktu makan dinamis yang bisa ditambah Operator
 * (mis. "snack-malam"). Tanpa ini, MySQL menolak nilai baru dengan
 * error "Data truncated for column 'waktu_makan'".
 */
return new class extends Migration {
    public function up(): void
    {
        DB::statement("ALTER TABLE `menu` MODIFY `waktu_makan` VARCHAR(50) NOT NULL");
        DB::statement("ALTER TABLE `konsultasi_menu` MODIFY `waktu_makan` VARCHAR(50) NOT NULL");
    }

    public function down(): void
    {
        $enum = "ENUM('pagi','selingan-siang','siang','selingan-sore','malam')";
        DB::statement("ALTER TABLE `menu` MODIFY `waktu_makan` {$enum} NOT NULL");
        DB::statement("ALTER TABLE `konsultasi_menu` MODIFY `waktu_makan` {$enum} NOT NULL");
    }
};
