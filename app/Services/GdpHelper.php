<?php

namespace App\Services;

/**
 * Kategori GDP (glukosa darah puasa) untuk info kecil di UI.
 * Murni informasi (riwayat/label) — TIDAK memengaruhi kalori, MOORA, atau
 * status pasien. Sumber: PERKENI 2024, bagian 3.2 Diagnosis (hlm. 5).
 */
class GdpHelper
{
    public static function kategori(?float $gdp): ?array
    {
        if ($gdp === null) {
            return null;
        }
        return match (true) {
            $gdp >= 126 => ['label' => 'Diabetes', 'kelas' => 'rose',   'ket' => '≥ 126 mg/dL'],
            $gdp >= 100 => ['label' => 'Prediabetes', 'kelas' => 'amber', 'ket' => '100–125 mg/dL'],
            default     => ['label' => 'Normal', 'kelas' => 'emerald', 'ket' => '< 100 mg/dL'],
        };
    }

    /** Sumber, untuk ditampilkan sebagai keterangan kecil di bawah label. */
    public const SUMBER = 'Kriteria diagnosis PERKENI 2024, bagian 3.2 (hlm. 5)';
}
