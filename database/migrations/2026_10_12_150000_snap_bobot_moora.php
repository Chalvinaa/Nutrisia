<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Revisi pascaseminar: perhitungan_moora menyimpan bobot dan jenis (cost/benefit) kriteria yang dipakai
 * saat konsultasi (snap_bobot, snap_tipe), sehingga Detail Perhitungan pada riwayat tidak berubah bila
 * bobot atau jenis kriteria diubah di kemudian hari.
 *
 * Konsultasi lama diisi dari data yang sudah tersimpan, bukan dari pengaturan saat ini:
 *   - bobot  = terbobot / normalisasi (dibulatkan 2 desimal, memakai baris dengan normalisasi terbesar)
 *   - jenis  = kombinasi cost/benefit yang menghasilkan kembali nilai Yi tersimpan (konsultasi_menu.yi_score).
 * Bila tidak ada kombinasi yang cocok, dipakai pengaturan saat ini sebagai cadangan.
 */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('perhitungan_moora', 'snap_bobot')) {
            return;   // sudah dikonversi
        }

        Schema::table('perhitungan_moora', function (Blueprint $t) {
            $t->decimal('snap_bobot', 5, 4)->nullable()->after('terbobot');
            $t->enum('snap_tipe', ['cost', 'benefit'])->nullable()->after('snap_bobot');
        });

        $kriteriaTipe = DB::table('kriteria')->pluck('tipe', 'id_kriteria')->all();
        $tepat = 0; $cadangan = 0;

        foreach (DB::table('konsultasi')->select('id_konsultasi', 'id_penyakit')->get() as $k) {
            $rows = DB::table('perhitungan_moora')->where('id_konsultasi', $k->id_konsultasi)->get();
            if ($rows->isEmpty()) {
                continue;
            }
            $kode = $rows->pluck('id_kriteria')->unique()->values()->all();
            $sekarang = DB::table('bobot')->where('id_penyakit', $k->id_penyakit)->get()->keyBy('id_kriteria');

            // --- bobot saat konsultasi ---
            $bobot = [];
            foreach ($kode as $kr) {
                $r = $rows->where('id_kriteria', $kr)->sortByDesc('normalisasi')->first();
                $bobot[$kr] = ((float) $r->normalisasi > 0)
                    ? round((float) $r->terbobot / (float) $r->normalisasi, 2)
                    : (isset($sekarang[$kr]) ? (float) $sekarang[$kr]->bobot : 0.0);
            }

            // --- jenis saat konsultasi: cari kombinasi yang cocok dengan Yi tersimpan ---
            $tipeSekarang = [];
            foreach ($kode as $i => $kr) {
                $tipeSekarang[$kr] = isset($sekarang[$kr]) ? $sekarang[$kr]->tipe : ($kriteriaTipe[$kr] ?? 'benefit');
            }
            $yi = DB::table('konsultasi_menu')->where('id_konsultasi', $k->id_konsultasi)->get();
            $perMenu = [];
            foreach ($rows as $r) {
                $perMenu[$r->waktu_makan.'|'.$r->id_menu][$r->id_kriteria] = (float) $r->terbobot;
            }
            $n = count($kode);
            $cocok = [];
            for ($mask = 0; $mask < (1 << $n); $mask++) {
                $ok = true;
                foreach ($yi as $baris) {
                    $h = 0.0;
                    foreach ($kode as $i => $kr) {
                        $v = $perMenu[$baris->waktu_makan.'|'.$baris->id_menu][$kr] ?? 0.0;
                        $h += (($mask >> $i) & 1) ? $v : -$v;
                    }
                    if (abs($h - (float) $baris->yi_score) > 0.0006) { $ok = false; break; }
                }
                if ($ok) { $cocok[] = $mask; }
            }

            $tipe = $tipeSekarang;
            if ($cocok && $yi->isNotEmpty()) {
                $terbaik = null; $jarakMin = PHP_INT_MAX;
                foreach ($cocok as $mask) {
                    $jarak = 0;
                    foreach ($kode as $i => $kr) {
                        $jenis = (($mask >> $i) & 1) ? 'benefit' : 'cost';
                        if ($jenis !== $tipeSekarang[$kr]) { $jarak++; }
                    }
                    if ($jarak < $jarakMin) { $jarakMin = $jarak; $terbaik = $mask; }
                }
                foreach ($kode as $i => $kr) { $tipe[$kr] = (($terbaik >> $i) & 1) ? 'benefit' : 'cost'; }
                $tepat++;
            } else {
                $cadangan++;
            }

            foreach ($kode as $kr) {
                DB::table('perhitungan_moora')
                    ->where('id_konsultasi', $k->id_konsultasi)->where('id_kriteria', $kr)
                    ->update(['snap_bobot' => $bobot[$kr], 'snap_tipe' => $tipe[$kr]]);
            }
        }

        DB::statement('ALTER TABLE `perhitungan_moora` MODIFY `snap_bobot` DECIMAL(5,4) NOT NULL, MODIFY `snap_tipe` ENUM(\'cost\',\'benefit\') NOT NULL');
        if ($tepat + $cadangan > 0) {
            echo PHP_EOL."  Konsultasi lama: {$tepat} dipulihkan dari data tersimpan, {$cadangan} memakai pengaturan saat ini (tidak ada Yi tersimpan yang cocok).".PHP_EOL;
        }
    }

    public function down(): void
    {
        Schema::table('perhitungan_moora', fn (Blueprint $t) => $t->dropColumn(['snap_bobot', 'snap_tipe']));
    }
};
