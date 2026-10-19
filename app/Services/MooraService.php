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
                $sumKuadrat += pow($m->nilai($k->id_kriteria), 2);
            }
            $pembagi[$k->id_kriteria] = $sumKuadrat > 0 ? sqrt($sumKuadrat) : 1.0;
        }

        // 3 & 4. Normalisasi terbobot lalu Yi = Σbenefit − Σcost
        $hasil = [];
        foreach ($menus as $m) {
            $yi = 0.0;
            foreach ($kriteria as $k) {
                $norm     = $m->nilai($k->id_kriteria) / $pembagi[$k->id_kriteria];
                $terbobot = $norm * ($bobot[$k->id_kriteria] ?? 0);

                // Jenis per penyakit; bila belum diatur, pakai jenis bawaan kriteria
                $jenis = $tipe[$k->id_kriteria] ?? $k->tipe;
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
    public function rekomendasi(Penyakit $penyakit, float $kaloriHarian = 0, int $topN = 7): array
    {
        $kriteria = Kriteria::orderBy('urutan')->get();

        // Ambil bobot & jenis milik penyakit ini: [kode => nilai]
        $bobot = [];
        $tipe  = [];
        foreach ($penyakit->kriteria as $k) {
            $bobot[$k->id_kriteria] = (float) $k->pivot->bobot;
            $tipe[$k->id_kriteria]  = $k->pivot->tipe ?? $k->tipe;
        }

        // Persentase kalori tiap waktu makan (untuk target kalori per waktu makan)
        $persentase = \App\Models\PembagianMakan::aktif()->pluck('persentase', 'waktu_makan')->all();

        $rekomendasi = [];
        foreach (array_keys(Menu::waktuList()) as $waktu) {
            // 1) target kalori waktu makan = kalori harian x persentase
            $target = $kaloriHarian * (($persentase[$waktu] ?? 0) / 100);
            // 2) filter menu di sekitar target (90-110%), lalu 3) MOORA (tetap 6 kriteria)
            $menus  = $this->filterKalori(Menu::aktif()->waktu($waktu)->urutKode()->get(), $target, $topN);
            $hasil  = $this->hitung($menus, $kriteria, $bobot, $tipe);
            $rekomendasi[$waktu] = array_slice($hasil, 0, $topN);
        }

        return $rekomendasi;
    }

    /**
     * Filter menu berdasarkan kedekatan dengan target kalori per waktu makan.
     * Ambang bertahap 90-110% -> 80-110% -> 70-120% (klasifikasi tingkat kecukupan
     * energi Depkes 1996 / WNPG: normal 90-110%). Bila kandidat < $minN, diambil
     * $minN menu terdekat ke target. Bila $target = 0 (tidak diisi), tidak difilter.
     */
    private function filterKalori(Collection $menus, float $target, int $minN): Collection
    {
        if ($target <= 0 || $menus->count() <= $minN) {
            return $menus->values();
        }
        foreach ([[0.90, 1.10], [0.80, 1.10], [0.70, 1.20]] as [$lo, $hi]) {
            $f = $menus->filter(fn ($m) => $m->kalori >= $target * $lo && $m->kalori <= $target * $hi);
            if ($f->count() >= $minN) {
                return $f->values();
            }
        }
        return $menus->sortBy(fn ($m) => abs($m->kalori - $target))->take($minN)->values();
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
            foreach ($menus as $m) { $s += pow((float) $m->nilai($k->id_kriteria), 2); }
            $pembagi[$k->id_kriteria] = $s > 0 ? sqrt($s) : 1.0;
        }

        $kolKriteria = [];
        foreach ($kriteria as $k) {
            $kolKriteria[] = [
                'kode'  => $k->id_kriteria,
                'nama'  => $k->nama,
                'bobot' => round((float) ($bobot[$k->id_kriteria] ?? 0), 4),
                'jenis' => $tipe[$k->id_kriteria] ?? $k->tipe,
            ];
        }

        $baris = [];
        foreach ($menus as $m) {
            $sel = [];
            $yi  = 0.0;
            foreach ($kriteria as $k) {
                $nilai    = (float) $m->nilai($k->id_kriteria);
                $norm     = $nilai / $pembagi[$k->id_kriteria];
                $terbobot = $norm * (float) ($bobot[$k->id_kriteria] ?? 0);
                $jenis    = $tipe[$k->id_kriteria] ?? $k->tipe;
                $yi      += ($jenis === 'benefit') ? $terbobot : -$terbobot;
                $sel[$k->id_kriteria] = [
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

    /**
     * Detail perhitungan MOORA sebuah konsultasi yang SUDAH TERSIMPAN, disusun dari tabel perhitungan_moora
     * (nilai, normalisasi, terbobot, serta bobot dan jenis saat itu) dan konsultasi_menu (Yi dan peringkat).
     * Hasilnya tidak berubah walau bobot, jenis, atau data menu diubah setelahnya.
     * Bentuk keluaran sama dengan detailPerWaktu(), sehingga memakai tampilan yang sama.
     */
    public function detailTersimpan(\App\Models\Konsultasi $konsultasi): array
    {
        $rows = \App\Models\Moora::where('id_konsultasi', $konsultasi->getKey())->get();
        if ($rows->isEmpty()) {
            return [];
        }
        $kriteria = Kriteria::orderBy('urutan')->get()->keyBy('id_kriteria');
        $menus    = Menu::whereIn('id_menu', $rows->pluck('id_menu')->unique())->get()->keyBy('id_menu');
        $hasil    = \App\Models\KonsultasiMenu::where('id_konsultasi', $konsultasi->getKey())->get()
            ->keyBy(fn ($r) => $r->waktu_makan.'|'.$r->id_menu);

        $detail = [];
        foreach (Menu::waktuList() as $waktu => $label) {
            $perWaktu = $rows->where('waktu_makan', $waktu);
            if ($perWaktu->isEmpty()) { continue; }

            $kol = [];
            foreach ($kriteria as $kode => $kr) {
                $r = $perWaktu->firstWhere('id_kriteria', $kode);
                if (! $r) { continue; }
                $kol[] = ['kode' => $kode, 'nama' => $kr->nama, 'bobot' => round((float) $r->snap_bobot, 4), 'jenis' => $r->snap_tipe];
            }

            $baris = [];
            foreach ($perWaktu->groupBy('id_menu') as $idMenu => $set) {
                $sel = []; $yi = 0.0;
                foreach ($kol as $c) {
                    $r = $set->firstWhere('id_kriteria', $c['kode']);
                    if (! $r) { continue; }
                    $sel[$c['kode']] = ['nilai' => (float) $r->nilai, 'norm' => round((float) $r->normalisasi, 4), 'terbobot' => round((float) $r->terbobot, 4)];
                    $yi += ($c['jenis'] === 'benefit') ? (float) $r->terbobot : -(float) $r->terbobot;
                }
                $simpan = $hasil[$waktu.'|'.$idMenu] ?? null;
                $baris[] = [
                    'menu'    => $menus[$idMenu] ?? new Menu(['id_menu' => $idMenu, 'nama' => '(menu sudah dihapus)']),
                    'sel'     => $sel,
                    'yi'      => $simpan ? round((float) $simpan->yi_score, 4) : round($yi, 4),
                    '_simpan' => $simpan ? (int) $simpan->ranking : null,
                ];
            }
            // Urutan: tujuh teratas sesuai peringkat tersimpan, sisanya menurut Yi (kode menu menjadi pemutus seri)
            usort($baris, function ($a, $b) {
                $kodeA = (string) $a['menu']->id_menu; $kodeB = (string) $b['menu']->id_menu;
                $ra = $a['_simpan'] ?? PHP_INT_MAX; $rb = $b['_simpan'] ?? PHP_INT_MAX;
                return [$ra, -$a['yi'], strlen($kodeA), $kodeA] <=> [$rb, -$b['yi'], strlen($kodeB), $kodeB];
            });
            foreach ($baris as $i => &$r) { $r['ranking'] = $i + 1; unset($r['_simpan']); }
            unset($r);

            $detail[$waktu] = ['label' => $label, 'kriteria' => $kol, 'baris' => $baris];
        }

        return $detail;
    }

    /** Detail perhitungan MOORA untuk tiap waktu makan pada suatu penyakit. */
    public function detailPerWaktu(Penyakit $penyakit, float $kaloriHarian = 0): array
    {
        $kriteria = Kriteria::orderBy('urutan')->get();
        $bobot = [];
        $tipe  = [];
        foreach ($penyakit->kriteria as $k) {
            $bobot[$k->id_kriteria] = (float) $k->pivot->bobot;
            $tipe[$k->id_kriteria]  = $k->pivot->tipe ?? $k->tipe;
        }

        $persentase = \App\Models\PembagianMakan::aktif()->pluck('persentase', 'waktu_makan')->all();

        $detail = [];
        foreach (Menu::waktuList() as $waktu => $label) {
            $target = $kaloriHarian * (($persentase[$waktu] ?? 0) / 100);
            $menus  = $this->filterKalori(Menu::aktif()->waktu($waktu)->urutKode()->get(), $target, 7);
            if ($menus->isEmpty()) { continue; }
            $detail[$waktu] = ['label' => $label] + $this->hitungDetail($menus, $kriteria, $bobot, $tipe);
        }

        return $detail;
    }

}
