<?php
namespace App\Services;

use App\Models\Kriteria;
use App\Models\Menu;
use App\Models\Penyakit;
use Illuminate\Support\Collection;

/**
 * Metode MOORA (Multi-Objective Optimization by Ratio Analysis).
 *
 * Langkah:
 *   1. Matriks keputusan  (menu x kriteria)
 *   2. Normalisasi        x_ij / sqrt(Σ x_ij²)
 *   3. Pembobotan         w_j * normalisasi
 *   4. Optimasi           Yi = Σ(benefit) − Σ(cost)
 *   5. Perankingan        urut Yi menurun
 *
 * CATATAN: bobot DAN jenis (cost/benefit) diambil dari pivot bobot_kriteria,
 * sehingga keduanya dapat berbeda untuk setiap penyakit penyerta.
 */
class MooraService
{
    /**
     * Jalankan MOORA untuk satu kelompok menu (satu waktu makan).
     *
     * @param  Collection<Menu>     $menus     menu kandidat (sudah difilter waktu makan)
     * @param  Collection<Kriteria> $kriteria  daftar kriteria
     * @param  array<string,float>  $bobot     [kode_kriteria => bobot]
     * @param  array<string,string> $tipe      [kode_kriteria => 'cost'|'benefit']
     * @return array<int,array{menu:Menu,yi:float,ranking:int}>
     */
    public function hitung(Collection $menus, Collection $kriteria, array $bobot, array $tipe = []): array
    {
        if ($menus->isEmpty()) {
            return [];
        }

        // 1 & 2. Pembagi normalisasi per kriteria: sqrt(Σ x²)
        $pembagi = [];
        foreach ($kriteria as $k) {
            $sumKuadrat = 0.0;
            foreach ($menus as $m) {
                $sumKuadrat += pow($m->nilai($k->kode), 2);
            }
            $pembagi[$k->kode] = $sumKuadrat > 0 ? sqrt($sumKuadrat) : 1.0;
        }

        // 3 & 4. Normalisasi terbobot lalu Yi = Σbenefit − Σcost
        $hasil = [];
        foreach ($menus as $m) {
            $yi = 0.0;
            foreach ($kriteria as $k) {
                $norm     = $m->nilai($k->kode) / $pembagi[$k->kode];
                $terbobot = $norm * ($bobot[$k->kode] ?? 0);

                // Jenis per penyakit; bila belum diatur, pakai jenis bawaan kriteria
                $jenis = $tipe[$k->kode] ?? $k->tipe;
                $yi += ($jenis === 'benefit') ? $terbobot : -$terbobot;
            }
            $hasil[] = ['menu' => $m, 'yi' => round($yi, 6)];
        }

        // 5. Ranking (Yi terbesar = terbaik)
        usort($hasil, fn ($a, $b) => $b['yi'] <=> $a['yi']);
        foreach ($hasil as $i => &$row) {
            $row['ranking'] = $i + 1;
        }

        return $hasil;
    }

    /**
     * Rekomendasi lengkap: N menu teratas untuk setiap waktu makan.
     *
     * @return array<string,array> [waktu_makan => hasil MOORA (maks $topN)]
     */
    public function rekomendasi(Penyakit $penyakit, int $topN = 7): array
    {
        $kriteria = Kriteria::orderBy('id')->get();

        // Ambil bobot & jenis milik penyakit ini: [kode => nilai]
        $bobot = [];
        $tipe  = [];
        foreach ($penyakit->kriteria as $k) {
            $bobot[$k->kode] = (float) $k->pivot->bobot;
            $tipe[$k->kode]  = $k->pivot->tipe ?? $k->tipe;
        }

        $rekomendasi = [];
        foreach (array_keys(Menu::WAKTU) as $waktu) {
            $menus = Menu::aktif()->waktu($waktu)->get();
            $hasil = $this->hitung($menus, $kriteria, $bobot, $tipe);
            $rekomendasi[$waktu] = array_slice($hasil, 0, $topN);
        }

        return $rekomendasi;
    }
}
