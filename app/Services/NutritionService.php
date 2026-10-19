<?php
namespace App\Services;

use App\Models\Pasien;

/**
 * Perhitungan status gizi & kebutuhan kalori (pendekatan Konsensus PERKENI).
 * Semua angka bersifat contoh implementasi untuk SPK; sesuaikan dengan
 * rumus final yang kamu pakai di naskah skripsi bila berbeda.
 */
class NutritionService
{
    /** Faktor aktivitas (persen penambahan dari basal) */
    private const AKTIVITAS = [
        'istirahat'    => 0.10,
        'ringan'       => 0.20,
        'sedang'       => 0.30,
        'berat'        => 0.40,
        'sangat_berat' => 0.50,
    ];

    public function hitung(Pasien $p): array
    {
        $tbM = $p->tinggi_badan / 100;
        $bmi = $tbM > 0 ? $p->berat_badan / ($tbM * $tbM) : 0;

        $status  = $this->statusGizi($bmi);
        $bbIdeal = $this->beratBadanIdeal($p);
        $kalori  = $this->kebutuhanKalori($p, $bbIdeal, $status);

        return [
            'bmi'         => round($bmi, 2),
            'status_gizi' => $status['label'],
            'bb_ideal'    => round($bbIdeal, 1),
            'kalori'      => round($kalori, 0),
            // Distribusi zat gizi dari total kalori
            'karbohidrat' => round(($kalori * 0.60) / 4, 1),   // 60% : 4 kkal/g
            'protein'     => round(($kalori * 0.15) / 4, 1),   // 15% : 4 kkal/g
            'lemak'       => round(($kalori * 0.25) / 9, 1),   // 25% : 9 kkal/g
            'natrium'     => 1500,                              // mg (batas diet DM+HT)
            'serat'       => 30,                                // g
            // Pembagian kalori per waktu makan (Tabel 4.5 naskah skripsi):
            // pagi 20%, selingan pagi 12,5%, siang 30%, selingan sore 12,5%, malam 25%
            'per_waktu'   => $this->pembagianWaktuMakan($kalori),
        ];
    }

    /** Pembagian kalori harian ke tiap waktu makan */
    private function pembagianWaktuMakan(float $kalori): array
    {
        // Nilai default bila tabel belum ada / kosong (fallback aman)
        $porsi = [
            ['key' => 'pagi',           'label' => 'Makan Pagi',     'persen' => 20],
            ['key' => 'selingan-siang', 'label' => 'Selingan Pagi',  'persen' => 12.5],
            ['key' => 'siang',          'label' => 'Makan Siang',    'persen' => 30],
            ['key' => 'selingan-sore',  'label' => 'Selingan Sore',  'persen' => 12.5],
            ['key' => 'malam',          'label' => 'Makan Malam',    'persen' => 25],
        ];

        // Ambil persentase yang dapat diatur Kepala Gizi dari basis data (jika tersedia)
        try {
            $rows = \App\Models\PembagianMakan::aktif()->urut()->get();
            if ($rows->isNotEmpty()) {
                $porsi = $rows->map(fn ($r) => [
                    'key'    => $r->waktu_makan,
                    'label'  => $r->label,
                    'persen' => (float) $r->persentase,
                ])->all();
            }
        } catch (\Throwable $e) {
            // biarkan memakai nilai default
        }
        // Normalisasi terhadap total persentase aktif (agar kalori selalu terbagi penuh
        // meski ada waktu makan yang dinonaktifkan sehingga totalnya tidak 100%).
        $totalPersen = array_sum(array_column($porsi, 'persen'));
        $pembagi = $totalPersen > 0 ? $totalPersen : 100;
        return array_map(function ($p) use ($kalori, $pembagi) {
            $p['kalori'] = round($kalori * $p['persen'] / $pembagi, 0);
            return $p;
        }, $porsi);
    }

    /**
     * Klasifikasi IMT sesuai kategori WHO untuk Asia-Pasifik:
     *   BB Kurang   < 18.5
     *   BB Normal   18.5 - 22.9
     *   Dengan Risiko 23.0 - 24.9
     *   Obesitas I  25.0 - 29.9
     *   Obesitas II >= 30.0
     *
     * CATATAN: nilai koreksi Obesitas I (-20%) & Obesitas II (-30%) memperluas
     * pola koreksi bertingkat -10% per kelas di atas (Risiko -10%, Obesitas I
     * -20%, Obesitas II -30%). Sesuaikan bila rujukan skripsi menetapkan nilai
     * yang berbeda.
     */
    private function statusGizi(float $bmi): array
    {
        return match (true) {
            $bmi < 18.5 => ['label' => 'Kurang (Underweight)', 'koreksi' => 0.20],
            $bmi < 23.0 => ['label' => 'Normal',               'koreksi' => 0.00],
            $bmi < 25.0 => ['label' => 'Dengan Risiko',        'koreksi' => -0.10],
            $bmi < 30.0 => ['label' => 'Obesitas I',           'koreksi' => -0.20],
            default     => ['label' => 'Obesitas II',          'koreksi' => -0.30],
        };
    }

    /** Berat badan ideal (Broca) */
    private function beratBadanIdeal(Pasien $p): float
    {
        $tb = $p->tinggi_badan;
        if (($p->jenis_kelamin === 'L' && $tb < 160) || ($p->jenis_kelamin === 'P' && $tb < 150)) {
            return $tb - 100;
        }
        return ($tb - 100) * 0.90;
    }

    /** Total kebutuhan kalori harian */
    private function kebutuhanKalori(Pasien $p, float $bbIdeal, array $status): float
    {
        // Basal
        $basal = $bbIdeal * ($p->jenis_kelamin === 'L' ? 30 : 25);

        // Koreksi umur
        $umurKoreksi = match (true) {
            $p->umur >= 70 => -0.20,
            $p->umur >= 60 => -0.10,
            $p->umur >= 40 => -0.05,
            default        => 0.00,
        };

        $aktivitas = self::AKTIVITAS[$p->aktivitas] ?? 0.20;

        $total = $basal
               + ($basal * $umurKoreksi)
               + ($basal * $aktivitas)
               + ($basal * $status['koreksi']);

        // Diklem ke rentang aman 1.300–2.500 kkal/hari. Nilai ini jadi batas keras
        // yang dipakai untuk semua perhitungan turunan (distribusi zat gizi,
        // pembagian per waktu makan, filter menu MOORA).
        return max(1300, min($total, 2500));
    }
}
