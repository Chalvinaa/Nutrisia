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
        ];
    }

    /** Klasifikasi BMI Asia-Pasifik */
    private function statusGizi(float $bmi): array
    {
        return match (true) {
            $bmi < 18.5 => ['label' => 'Kurang (Underweight)', 'koreksi' => 0.20],
            $bmi < 23.0 => ['label' => 'Normal',               'koreksi' => 0.00],
            $bmi < 25.0 => ['label' => 'Berlebih (Risiko)',    'koreksi' => -0.10],
            default     => ['label' => 'Obesitas',             'koreksi' => -0.20],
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

        return max($total, 800); // jaga-jaga batas bawah wajar
    }
}
