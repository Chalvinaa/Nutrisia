<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Pembuat kode berurutan (bukan auto increment database), mis. BB-0001, KM-000001, PM-000001.
 * Dipanggil di dalam transaksi penyimpanan; baris terakhir dikunci agar dua penyimpanan bersamaan
 * tidak menghasilkan kode yang sama.
 */
class KodeUrut
{
    /** @return string[] sebanyak $jumlah kode berikutnya */
    public static function berikut(string $tabel, string $kolom, string $prefix, int $lebar, int $jumlah = 1): array
    {
        $awal  = strlen($prefix) + 1;
        $akhir = (int) DB::table($tabel)->lockForUpdate()
            ->where($kolom, 'like', $prefix.'%')
            ->max(DB::raw("CAST(SUBSTRING(`{$kolom}`, {$awal}) AS UNSIGNED)"));

        $hasil = [];
        for ($i = 1; $i <= $jumlah; $i++) {
            $hasil[] = $prefix.str_pad((string) ($akhir + $i), $lebar, '0', STR_PAD_LEFT);
        }

        return $hasil;
    }
}
