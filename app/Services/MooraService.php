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
        foreach (array_keys(Menu::waktuList()) as $waktu) {
            $menus = Menu::aktif()->waktu($waktu)->get();
            $hasil = $this->hitung($menus, $kriteria, $bobot, $tipe);
            $rekomendasi[$waktu] = array_slice($hasil, 0, $topN);
        }

        return $rekomendasi;
    }

    /**
     * Susun rekomendasi per-waktu-makan menjadi paket menu lengkap sehari.
     * Paket ke-k = menu peringkat ke-k dari tiap waktu makan.
     * Bila menu suatu waktu makan kurang dari $jumlah, dipakai peringkat terakhir yang ada.
     *
     * @param  array<string,array>  $rekomendasi  [waktu => [ {menu,yi,ranking}, ... ]]
     * @return array<int,array{no:int,items:array,total:array}>
     */
    public static function paketkan(array $rekomendasi, int $jumlah = 7): array
    {
        $waktuList = \App\Models\Menu::waktuList(); // [kode => label]
        $keys = ['kalori', 'karbohidrat', 'protein', 'lemak', 'natrium', 'serat'];
        $paket = [];

        for ($k = 0; $k < $jumlah; $k++) {
            $items = [];
            $total = array_fill_keys($keys, 0.0);

            foreach ($waktuList as $wk => $label) {
                $list = $rekomendasi[$wk] ?? [];
                if (empty($list)) {
                    continue; // waktu makan tanpa menu, dilewati
                }
                $idx = min($k, count($list) - 1); // peringkat terakhir bila kurang dari $jumlah
                $row = $list[$idx];
                $m   = $row['menu'];
                $items[$wk] = [
                    'label'   => $label,
                    'menu'    => $m,
                    'yi'      => $row['yi'],
                    'ranking' => $row['ranking'],
                ];
                foreach ($keys as $key) {
                    $total[$key] += (float) ($m->$key ?? 0);
                }
            }

            if (! empty($items)) {
                $paket[$k + 1] = ['no' => $k + 1, 'items' => $items, 'total' => $total];
            }
        }

        return $paket;
    }


    /** Detail perhitungan MOORA satu kelompok menu (untuk ditampilkan / edukatif). */
    public function hitungDetail(Collection $menus, Collection $kriteria, array $bobot, array $tipe = []): array
    {
        if ($menus->isEmpty()) {
            return ['kriteria' => [], 'baris' => []];
        }

        $pembagi = [];
        foreach ($kriteria as $k) {
            $s = 0.0;
            foreach ($menus as $m) { $s += pow((float) $m->nilai($k->kode), 2); }
            $pembagi[$k->kode] = $s > 0 ? sqrt($s) : 1.0;
        }

        $kolKriteria = [];
        foreach ($kriteria as $k) {
            $kolKriteria[] = [
                'kode'  => $k->kode,
                'nama'  => $k->nama,
                'bobot' => round((float) ($bobot[$k->kode] ?? 0), 4),
                'jenis' => $tipe[$k->kode] ?? $k->tipe,
            ];
        }

        $baris = [];
        foreach ($menus as $m) {
            $sel = [];
            $yi  = 0.0;
            foreach ($kriteria as $k) {
                $nilai    = (float) $m->nilai($k->kode);
                $norm     = $nilai / $pembagi[$k->kode];
                $terbobot = $norm * (float) ($bobot[$k->kode] ?? 0);
                $jenis    = $tipe[$k->kode] ?? $k->tipe;
                $yi      += ($jenis === 'benefit') ? $terbobot : -$terbobot;
                $sel[$k->kode] = [
                    'nilai'    => $nilai,
                    'norm'     => round($norm, 4),
                    'terbobot' => round($terbobot, 4),
                ];
            }
            $baris[] = ['menu' => $m, 'sel' => $sel, 'yi' => round($yi, 4)];
        }

        usort($baris, fn ($a, $b) => $b['yi'] <=> $a['yi']);
        foreach ($baris as $i => &$r) { $r['ranking'] = $i + 1; }

        return ['kriteria' => $kolKriteria, 'baris' => $baris];
    }

    /** Detail perhitungan MOORA untuk tiap waktu makan pada suatu penyakit. */
    public function detailPerWaktu(Penyakit $penyakit): array
    {
        $kriteria = Kriteria::orderBy('id')->get();
        $bobot = [];
        $tipe  = [];
        foreach ($penyakit->kriteria as $k) {
            $bobot[$k->kode] = (float) $k->pivot->bobot;
            $tipe[$k->kode]  = $k->pivot->tipe ?? $k->tipe;
        }

        $detail = [];
        foreach (Menu::waktuList() as $waktu => $label) {
            $menus = Menu::aktif()->waktu($waktu)->get();
            if ($menus->isEmpty()) { continue; }
            $detail[$waktu] = ['label' => $label] + $this->hitungDetail($menus, $kriteria, $bobot, $tipe);
        }

        return $detail;
    }

}
