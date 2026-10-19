<?php

namespace Tests\Unit;

use App\Models\{Kriteria, Menu, Pasien};
use App\Services\{MooraService, NutritionService};
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Mengikat perhitungan manual pada naskah (Subbab 4.1 dan 5.2.1) dengan kode program:
 * data pasien sampel dan 11 alternatif menu makan pagi.
 */
class PerhitunganManualTest extends TestCase
{
    use RefreshDatabase;

    public function test_kebutuhan_gizi_pasien_sampel_sama_dengan_perhitungan_manual(): void
    {
        // Laki-laki, 70 tahun, 72 kg, 172 cm, aktivitas ringan
        $pasien = new Pasien([
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => Carbon::today()->subYears(70)->subDays(10)->toDateString(),
            'berat_badan'   => 72,
            'tinggi_badan'  => 172,
            'aktivitas'     => 'ringan',
        ]);

        $hasil = (new NutritionService())->hitung($pasien);

        $this->assertEqualsWithDelta(24.34, $hasil['bmi'], 0.01);
        $this->assertSame('Dengan Risiko', $hasil['status_gizi']);
        $this->assertEqualsWithDelta(64.8, $hasil['bb_ideal'], 0.01);
        $this->assertEqualsWithDelta(1749.6, $hasil['kalori'], 1.0);   // 1.944 - 388,8 + 388,8 - 194,4
    }

    public function test_yi_dan_peringkat_moora_menu_makan_pagi_sama_dengan_perhitungan_manual(): void
    {
        $nama = ['kalori', 'karbohidrat', 'protein', 'lemak', 'natrium', 'serat'];
        $tipe = ['benefit', 'benefit', 'benefit', 'cost', 'cost', 'benefit'];
        $bobot = [0.18, 0.18, 0.17, 0.09, 0.23, 0.15];   // penyakit hipertensi

        $kriteria = collect();
        $bobotMap = $tipeMap = [];
        foreach ($nama as $i => $n) {
            $kriteria->push(new Kriteria(['nama' => ucfirst($n), 'id_kriteria' => $n, 'tipe' => $tipe[$i]]));
            $bobotMap[$n] = $bobot[$i];
            $tipeMap[$n] = $tipe[$i];
        }

        // [kalori, karbohidrat, protein, lemak, natrium, serat] dan Yi menurut perhitungan manual
        $data = [
            'MP17' => [[337, 43.5, 30.3, 4.5, 84, 5.5], 0.1832],
            'MP23' => [[377, 55.0, 26.2, 5.3, 105, 3.8], 0.1714],
            'MP15' => [[323, 58.5, 17.8, 2.4, 185, 6.8], 0.1531],
            'MP24' => [[383, 49.3, 20.6, 11.7, 73, 2.2], 0.1313],
            'MP22' => [[370, 42.5, 21.6, 14.0, 196, 7.9], 0.1248],
            'MP20' => [[357, 37.6, 23.0, 13.8, 107, 4.7], 0.1229],
            'MP16' => [[330, 52.1, 10.5, 7.7, 311, 9.4], 0.0970],
            'MP14' => [[317, 45.6, 13.8, 8.5, 148, 3.3], 0.0951],
            'MP21' => [[363, 42.5, 16.7, 13.0, 337, 7.5], 0.0706],
            'MP18' => [[343, 45.3, 16.2, 10.1, 381, 6.1], 0.0544],
            'MP19' => [[350, 44.3, 17.9, 9.5, 399, 5.9], 0.0537],
        ];

        $menus = collect();
        foreach ($data as $kode => [$nilai]) {
            $menus->push(new Menu(['nama' => $kode] + array_combine($nama, $nilai)));
        }

        $hasil = (new MooraService())->hitung($menus, $kriteria, $bobotMap, $tipeMap);

        $this->assertCount(11, $hasil);
        $peringkat = 1;
        foreach ($hasil as $baris) {
            $kode = $baris['menu']->nama;
            $this->assertSame($peringkat, $baris['ranking']);
            $this->assertEqualsWithDelta($data[$kode][1], $baris['yi'], 0.0001, "Yi {$kode}");
            $peringkat++;
        }
        $this->assertSame(['MP17', 'MP23', 'MP15', 'MP24', 'MP22', 'MP20', 'MP16', 'MP14', 'MP21', 'MP18', 'MP19'],
            array_map(fn ($b) => $b['menu']->nama, $hasil));
    }
}
