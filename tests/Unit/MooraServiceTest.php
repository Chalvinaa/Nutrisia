<?php

namespace Tests\Unit;

use App\Models\{Kriteria, Menu};
use App\Services\MooraService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatDataUji;
use Tests\TestCase;

/**
 * Pengujian metode MOORA: normalisasi, pembobotan, optimasi (Yi), perankingan,
 * penyaringan kalori, dan penyusunan paket menu harian.
 */
class MooraServiceTest extends TestCase
{
    use RefreshDatabase, BuatDataUji;

    /** Dua kriteria: Kalori (cost) dan Protein (benefit). */
    private function kriteriaDua()
    {
        return collect([
            new Kriteria(['nama' => 'Kalori',  'id_kriteria' => 'kalori',  'tipe' => 'cost']),
            new Kriteria(['nama' => 'Protein', 'id_kriteria' => 'protein', 'tipe' => 'benefit']),
        ]);
    }

    /** Menu A (kalori 300, protein 5) dan B (kalori 400, protein 12). */
    private function menuAB()
    {
        return collect([
            new Menu(['nama' => 'A', 'kalori' => 300, 'protein' => 5]),
            new Menu(['nama' => 'B', 'kalori' => 400, 'protein' => 12]),
        ]);
    }

    public function test_perhitungan_yi_dan_ranking_moora(): void
    {
        // Pembagi kalori = sqrt(300^2 + 400^2) = 500 ; pembagi protein = sqrt(5^2 + 12^2) = 13
        // Yi_A = 0,4 x (5/13) - 0,6 x (300/500) = -0,206154
        // Yi_B = 0,4 x (12/13) - 0,6 x (400/500) = -0,110769
        $hasil = (new MooraService())->hitung(
            $this->menuAB(), $this->kriteriaDua(),
            ['kalori' => 0.6, 'protein' => 0.4],
            ['kalori' => 'cost', 'protein' => 'benefit']
        );

        $this->assertCount(2, $hasil);
        $this->assertSame('B', $hasil[0]['menu']->nama);
        $this->assertSame(1, $hasil[0]['ranking']);
        $this->assertEqualsWithDelta(-0.110769, $hasil[0]['yi'], 0.000001);

        $this->assertSame('A', $hasil[1]['menu']->nama);
        $this->assertSame(2, $hasil[1]['ranking']);
        $this->assertEqualsWithDelta(-0.206154, $hasil[1]['yi'], 0.000001);
    }

    public function test_jenis_cost_benefit_mengikuti_penyakit_dan_mengubah_peringkat(): void
    {
        // Protein dijadikan COST (mis. nefropati): menu berprotein tinggi justru dikurangi.
        // Yi_A = -0,4 x (5/13) - 0,6 x 0,6 = -0,513846 ; Yi_B = -0,4 x (12/13) - 0,6 x 0,8 = -0,849231
        $hasil = (new MooraService())->hitung(
            $this->menuAB(), $this->kriteriaDua(),
            ['kalori' => 0.6, 'protein' => 0.4],
            ['kalori' => 'cost', 'protein' => 'cost']
        );

        $this->assertSame('A', $hasil[0]['menu']->nama);
        $this->assertEqualsWithDelta(-0.513846, $hasil[0]['yi'], 0.000001);
        $this->assertSame('B', $hasil[1]['menu']->nama);
        $this->assertEqualsWithDelta(-0.849231, $hasil[1]['yi'], 0.000001);
    }

    public function test_tanpa_menu_menghasilkan_daftar_kosong(): void
    {
        $this->assertSame([], (new MooraService())->hitung(collect(), $this->kriteriaDua(), ['kalori' => 1]));
    }

    public function test_kolom_bernilai_nol_tidak_menyebabkan_pembagian_nol(): void
    {
        $menus = collect([
            new Menu(['nama' => 'A', 'kalori' => 0, 'protein' => 0]),
            new Menu(['nama' => 'B', 'kalori' => 0, 'protein' => 0]),
        ]);

        $hasil = (new MooraService())->hitung($menus, $this->kriteriaDua(), ['kalori' => 0.5, 'protein' => 0.5]);

        $this->assertCount(2, $hasil);
        $this->assertEqualsWithDelta(0.0, $hasil[0]['yi'], 0.000001);
    }

    public function test_detail_perhitungan_memuat_normalisasi_dan_nilai_terbobot(): void
    {
        $detail = (new MooraService())->hitungDetail(
            $this->menuAB(), $this->kriteriaDua(),
            ['kalori' => 0.6, 'protein' => 0.4],
            ['kalori' => 'cost', 'protein' => 'benefit']
        );

        $this->assertCount(2, $detail['kriteria']);
        $this->assertCount(2, $detail['baris']);

        $baris = collect($detail['baris'])->keyBy(fn ($b) => $b['menu']->nama);
        $this->assertEqualsWithDelta(0.6, $baris['A']['sel']['kalori']['norm'], 0.0001);       // 300/500
        $this->assertEqualsWithDelta(0.36, $baris['A']['sel']['kalori']['terbobot'], 0.0001);  // 0,6 x 0,6
        $this->assertEqualsWithDelta(0.9231, $baris['B']['sel']['protein']['norm'], 0.0001);   // 12/13
        $this->assertSame(1, $baris['B']['ranking']);
    }

    public function test_rekomendasi_memakai_tujuh_menu_dan_membuang_menu_di_luar_rentang_kalori(): void
    {
        $penyakit = $this->buatPenyakit();

        // Kalori harian 2000, makan pagi 20% => target 400 kkal (rentang 90-110% = 360-440)
        $dalam = [];
        foreach ([380, 390, 395, 400, 405, 410, 420, 430] as $kal) {
            $dalam[] = $this->buatMenu('pagi', ['kalori' => $kal])->getKey();
        }
        $terlaluKecil = $this->buatMenu('pagi', ['kalori' => 100])->getKey();
        $terlaluBesar = $this->buatMenu('pagi', ['kalori' => 900])->getKey();

        $hasil = (new MooraService())->rekomendasi($penyakit, 2000, 7);

        $this->assertCount(7, $hasil['pagi']);

        $idTerpilih = array_map(fn ($r) => $r['menu']->getKey(), $hasil['pagi']);
        $this->assertNotContains($terlaluKecil, $idTerpilih);
        $this->assertNotContains($terlaluBesar, $idTerpilih);

        // Urutan Yi menurun dan ranking 1..7
        $yi = array_column($hasil['pagi'], 'yi');
        $urut = $yi; rsort($urut);
        $this->assertSame($urut, $yi);
        $this->assertSame([1, 2, 3, 4, 5, 6, 7], array_column($hasil['pagi'], 'ranking'));
    }

    public function test_paket_harian_menyusun_peringkat_ke_k_dari_tiap_waktu_makan(): void
    {
        $baris = fn (string $nama, float $kalori, int $rank) => [
            'menu' => new Menu(['nama' => $nama, 'kalori' => $kalori, 'karbohidrat' => 0, 'protein' => 0,
                                'lemak' => 0, 'natrium' => 0, 'serat' => 0]),
            'yi' => 0.1, 'ranking' => $rank,
        ];

        $rekomendasi = [
            'pagi'  => [$baris('P1', 100, 1), $baris('P2', 200, 2)],
            'siang' => [$baris('S1', 300, 1)],
        ];

        $paket = MooraService::paketkan($rekomendasi, 3);

        $this->assertCount(3, $paket);
        $this->assertEquals(400, $paket[1]['total']['kalori']); // P1 + S1
        $this->assertEquals(500, $paket[2]['total']['kalori']); // P2 + S1 (siang hanya punya 1 menu)
        $this->assertEquals(500, $paket[3]['total']['kalori']); // peringkat terakhir dipakai ulang
        $this->assertSame(['pagi', 'siang'], array_keys($paket[1]['items']));
    }
}
