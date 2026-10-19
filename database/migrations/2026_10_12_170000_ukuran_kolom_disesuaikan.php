<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Revisi pascaseminar: tipe dan panjang kolom disesuaikan dengan isi datanya (sebelumnya banyak kolom VARCHAR(255)).
 * Contoh: nik CHAR(16), nip VARCHAR(18), nama pasien VARCHAR(100), kode menu VARCHAR(10).
 *
 * Kolom kunci dan kunci tamu diubah bersamaan agar tipenya tetap sama. Sebelum mengubah apa pun, migrasi memeriksa
 * bahwa data yang ada muat pada ukuran baru; bila tidak, migrasi dihentikan dengan daftar kolom yang bermasalah.
 */
return new class extends Migration {
    /** tabel => [kolom => [definisi baru, panjang maksimum untuk pemeriksaan data (null = tanpa pemeriksaan)]] */
    private function rancangan(): array
    {
        return [
            // --- penyakit_penyerta dan turunannya
            'penyakit_penyerta' => ['id_penyakit' => ['VARCHAR(60) NOT NULL', 60], 'nama' => ['VARCHAR(60) NOT NULL', 60]],
            'pasien'            => ['id_penyakit' => ['VARCHAR(60) NULL', 60], 'nama' => ['VARCHAR(100) NOT NULL', 100], 'nik' => ['CHAR(16) NOT NULL', 16],
                                    'alamat' => ['VARCHAR(150) NULL', 150], 'kelurahan' => ['VARCHAR(50) NULL', 50], 'kecamatan' => ['VARCHAR(50) NULL', 50]],
            'bobot'             => ['id_penyakit' => ['VARCHAR(60) NOT NULL', 60], 'id_kriteria' => ['VARCHAR(20) NOT NULL', 20]],
            // --- kriteria
            'kriteria'          => ['id_kriteria' => ['VARCHAR(20) NOT NULL', 20], 'nama' => ['VARCHAR(30) NOT NULL', 30]],
            // --- waktu_makan dan menu
            'waktu_makan'       => ['waktu_makan' => ['VARCHAR(30) NOT NULL', 30], 'label' => ['VARCHAR(30) NOT NULL', 30]],
            'menu'              => ['id_menu' => ['VARCHAR(10) NOT NULL', 10], 'nama' => ['VARCHAR(150) NOT NULL', 150], 'waktu_makan' => ['VARCHAR(30) NOT NULL', 30]],
            // --- konsultasi dan hasilnya
            'konsultasi'        => ['id_konsultasi' => ['VARCHAR(20) NOT NULL', 20], 'id_penyakit' => ['VARCHAR(60) NULL', 60], 'nip' => ['VARCHAR(18) NOT NULL', 18],
                                    'status_gizi' => ['VARCHAR(30) NOT NULL', 30],
                                    'snap_aktivitas' => ["ENUM('istirahat','ringan','sedang','berat','sangat_berat') NULL", null]],
            'konsultasi_menu'   => ['id_konsultasi' => ['VARCHAR(20) NOT NULL', 20], 'id_menu' => ['VARCHAR(10) NOT NULL', 10], 'waktu_makan' => ['VARCHAR(30) NOT NULL', 30]],
            'perhitungan_moora' => ['id_konsultasi' => ['VARCHAR(20) NOT NULL', 20], 'id_menu' => ['VARCHAR(10) NOT NULL', 10], 'id_kriteria' => ['VARCHAR(20) NOT NULL', 20],
                                    'waktu_makan' => ['VARCHAR(30) NOT NULL', 30]],
            // --- user
            'user'              => ['nip' => ['VARCHAR(18) NOT NULL', 18], 'name' => ['VARCHAR(100) NOT NULL', 100], 'username' => ['VARCHAR(50) NOT NULL', 50],
                                    'email' => ['VARCHAR(100) NOT NULL', 100]],
        ];
    }

    public function up(): void
    {
        if (DB::table('information_schema.columns')->whereRaw('table_schema = DATABASE()')->where('table_name', 'pasien')->where('column_name', 'nik')->value('data_type') === 'char') {
            return;   // sudah dikonversi
        }

        // ---- pemeriksaan data sebelum mengubah apa pun
        $masalah = [];
        foreach ($this->rancangan() as $tabel => $kolom) {
            foreach ($kolom as $nama => [$definisi, $maks]) {
                if ($maks !== null) {
                    $terpanjang = (int) DB::table($tabel)->max(DB::raw("CHAR_LENGTH(`{$nama}`)"));
                    if ($terpanjang > $maks) {
                        $masalah[] = "{$tabel}.{$nama}: data terpanjang {$terpanjang} karakter, melebihi batas baru {$maks}.";
                    }
                }
            }
        }
        $aktivitasTidakSah = DB::table('konsultasi')->whereNotNull('snap_aktivitas')
            ->whereNotIn('snap_aktivitas', ['istirahat', 'ringan', 'sedang', 'berat', 'sangat_berat'])->count();
        if ($aktivitasTidakSah > 0) {
            $masalah[] = "konsultasi.snap_aktivitas: {$aktivitasTidakSah} baris berisi nilai di luar pilihan (istirahat, ringan, sedang, berat, sangat_berat).";
        }
        if ($masalah) {
            throw new RuntimeException("Migrasi dibatalkan sebelum mengubah apa pun. Data berikut tidak muat pada ukuran kolom baru:\n - ".implode("\n - ", $masalah)
                ."\nPerpendek data tersebut lalu ulangi migrasi.");
        }

        // ---- ubah ukuran: relasi dilepas dulu (kolom kunci dan kunci tamu diubah bersamaan), lalu dipasang kembali persis sama
        $relasi = DB::select(
            'SELECT k.constraint_name AS nama, k.table_name AS tabel, k.column_name AS kolom, k.referenced_table_name AS tabel_acuan, '
            .'k.referenced_column_name AS kolom_acuan, r.update_rule AS saat_ubah, r.delete_rule AS saat_hapus '
            .'FROM information_schema.key_column_usage k '
            .'JOIN information_schema.referential_constraints r ON r.constraint_schema = k.table_schema AND r.constraint_name = k.constraint_name AND r.table_name = k.table_name '
            .'WHERE k.table_schema = DATABASE() AND k.referenced_table_name IS NOT NULL'
        );
        foreach ($relasi as $r) {
            DB::statement("ALTER TABLE `{$r->tabel}` DROP FOREIGN KEY `{$r->nama}`");
        }

        foreach ($this->rancangan() as $tabel => $kolom) {
            foreach ($kolom as $nama => [$definisi]) {
                DB::statement("ALTER TABLE `{$tabel}` MODIFY `{$nama}` {$definisi}");
            }
        }

        foreach ($relasi as $r) {
            DB::statement("ALTER TABLE `{$r->tabel}` ADD CONSTRAINT `{$r->nama}` FOREIGN KEY (`{$r->kolom}`) "
                ."REFERENCES `{$r->tabel_acuan}` (`{$r->kolom_acuan}`) ON UPDATE {$r->saat_ubah} ON DELETE {$r->saat_hapus}");
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Migrasi ini tidak dapat dibatalkan otomatis. Pulihkan dari cadangan database yang dibuat sebelum migrasi.');
    }
};
