<?php

namespace Tests\Unit;

use App\Models\Pasien;
use App\Services\NutritionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Pengujian perhitungan status gizi & kebutuhan kalori (Tabel 4.1 - 4.5 naskah).
 */
class NutritionServiceTest extends TestCase
{
    use RefreshDatabase;

    private function hitung(array $data): array
    {
        $data = array_merge([
            'jenis_kelamin' => 'L', 'umur' => 30, 'berat_badan' => 55,
            'tinggi_badan' => 160, 'aktivitas' => 'ringan',
        ], $data);
        // Umur tidak disimpan: dibentuk dari tanggal lahir (ulang tahun ke-N sudah lewat 10 hari)
        $data['tanggal_lahir'] = \Carbon\Carbon::today()->subYears((int) $data['umur'])->subDays(10)->toDateString();
        unset($data['umur']);
        $pasien = new Pasien($data);

        return (new NutritionService())->hitung($pasien);
    }

    /** Tinggi 100 cm membuat IMT sama persis dengan berat badan (BB / 1^2). */
    public static function batasImt(): array
    {
        return [
            'kurang di bawah 18,5'         => [18.4, 'Kurang (Underweight)'],
            'normal batas bawah 18,5'      => [18.5, 'Normal'],
            'normal batas atas 22,9'       => [22.9, 'Normal'],
            'dengan risiko mulai 23,0'     => [23.0, 'Dengan Risiko'],
            'dengan risiko batas atas 24,9'=> [24.9, 'Dengan Risiko'],
            'obesitas I mulai 25,0'        => [25.0, 'Obesitas I'],
            'obesitas I batas atas 29,9'   => [29.9, 'Obesitas I'],
            'obesitas II mulai 30,0'       => [30.0, 'Obesitas II'],
        ];
    }

    #[DataProvider('batasImt')]
    public function test_klasifikasi_status_gizi_sesuai_batas_imt(float $bb, string $status): void
    {
        $hasil = $this->hitung(['berat_badan' => $bb, 'tinggi_badan' => 100]);

        $this->assertSame($status, $hasil['status_gizi']);
        $this->assertEqualsWithDelta($bb, $hasil['bmi'], 0.001);
    }

    public function test_berat_badan_ideal_rumus_broca(): void
    {
        // Laki-laki < 160 cm : TB - 100
        $this->assertEqualsWithDelta(55.0, $this->hitung(['jenis_kelamin' => 'L', 'tinggi_badan' => 155])['bb_ideal'], 0.01);
        // Perempuan < 150 cm : TB - 100
        $this->assertEqualsWithDelta(45.0, $this->hitung(['jenis_kelamin' => 'P', 'tinggi_badan' => 145])['bb_ideal'], 0.01);
        // Selain itu : (TB - 100) x 0,9
        $this->assertEqualsWithDelta(63.0, $this->hitung(['jenis_kelamin' => 'L', 'tinggi_badan' => 170])['bb_ideal'], 0.01);
    }

    /** Pasien dasar: L, TB 170, BB 65 (IMT normal), aktivitas ringan => basal 1890 kkal. */
    public static function koreksiUmur(): array
    {
        return [
            'umur 39 (0%)'   => [39, 2268.0],   // 1890 x (1 + 0,20)
            'umur 40 (-5%)'  => [40, 2173.5],   // 1890 x (1 + 0,20 - 0,05)
            'umur 59 (-5%)'  => [59, 2173.5],
            'umur 60 (-10%)' => [60, 2079.0],   // 1890 x (1 + 0,20 - 0,10)
            'umur 69 (-10%)' => [69, 2079.0],
            'umur 70 (-20%)' => [70, 1890.0],   // 1890 x (1 + 0,20 - 0,20)
        ];
    }

    #[DataProvider('koreksiUmur')]
    public function test_koreksi_umur_sesuai_tabel(int $umur, float $kaloriDiharapkan): void
    {
        $hasil = $this->hitung([
            'jenis_kelamin' => 'L', 'tinggi_badan' => 170, 'berat_badan' => 65,
            'umur' => $umur, 'aktivitas' => 'ringan',
        ]);

        $this->assertEqualsWithDelta($kaloriDiharapkan, $hasil['kalori'], 1.0);
    }

    /** Pasien dasar: L, TB 160, BB 55 (IMT normal), umur 30 => basal 1620 kkal. */
    public static function koreksiAktivitas(): array
    {
        return [
            'istirahat +10%'   => ['istirahat', 1782.0],
            'ringan +20%'      => ['ringan', 1944.0],
            'sedang +30%'      => ['sedang', 2106.0],
            'berat +40%'       => ['berat', 2268.0],
            'sangat berat +50%'=> ['sangat_berat', 2430.0],
        ];
    }

    #[DataProvider('koreksiAktivitas')]
    public function test_koreksi_aktivitas_fisik_lima_level(string $aktivitas, float $kaloriDiharapkan): void
    {
        $hasil = $this->hitung([
            'jenis_kelamin' => 'L', 'tinggi_badan' => 160, 'berat_badan' => 55,
            'umur' => 30, 'aktivitas' => $aktivitas,
        ]);

        $this->assertEqualsWithDelta($kaloriDiharapkan, $hasil['kalori'], 1.0);
    }

    public function test_koreksi_status_gizi_ikut_mempengaruhi_kalori(): void
    {
        // L, TB 170, BB 60 (IMT 20,76 normal) vs BB 70 (IMT 24,22 dengan risiko -10%)
        $normal  = $this->hitung(['jenis_kelamin' => 'L', 'tinggi_badan' => 170, 'berat_badan' => 60, 'umur' => 30, 'aktivitas' => 'sedang']);
        $risiko  = $this->hitung(['jenis_kelamin' => 'L', 'tinggi_badan' => 170, 'berat_badan' => 70, 'umur' => 30, 'aktivitas' => 'sedang']);

        $this->assertSame('Normal', $normal['status_gizi']);
        $this->assertSame('Dengan Risiko', $risiko['status_gizi']);
        // Basal 1890: normal 1890 x 1,30 = 2457 ; dengan risiko 1890 x 1,20 = 2268
        $this->assertEqualsWithDelta(2457.0, $normal['kalori'], 1.0);
        $this->assertEqualsWithDelta(2268.0, $risiko['kalori'], 1.0);
    }

    public function test_kalori_dibatasi_minimal_1300(): void
    {
        // P, TB 160, BB 65, umur 62, ringan => 1350 x 0,90 = 1215 -> dinaikkan ke 1300
        $hasil = $this->hitung([
            'jenis_kelamin' => 'P', 'tinggi_badan' => 160, 'berat_badan' => 65,
            'umur' => 62, 'aktivitas' => 'ringan',
        ]);

        $this->assertSame('Obesitas I', $hasil['status_gizi']);
        $this->assertEquals(1300, $hasil['kalori']);
    }

    public function test_kalori_dibatasi_maksimal_2500(): void
    {
        // L, TB 190, BB 100, umur 30, sangat berat => 2430 x 1,30 = 3159 -> diturunkan ke 2500
        $hasil = $this->hitung([
            'jenis_kelamin' => 'L', 'tinggi_badan' => 190, 'berat_badan' => 100,
            'umur' => 30, 'aktivitas' => 'sangat_berat',
        ]);

        $this->assertEquals(2500, $hasil['kalori']);
    }

    public function test_distribusi_zat_gizi_60_15_25_persen_energi(): void
    {
        // L, TB 165, BB 60, umur 35, berat => total 2457 kkal
        $hasil = $this->hitung([
            'jenis_kelamin' => 'L', 'tinggi_badan' => 165, 'berat_badan' => 60,
            'umur' => 35, 'aktivitas' => 'berat',
        ]);

        $this->assertEqualsWithDelta(2457.0, $hasil['kalori'], 1.0);
        $this->assertEqualsWithDelta(368.55, $hasil['karbohidrat'], 0.1); // 60% : 4
        $this->assertEqualsWithDelta(92.14, $hasil['protein'], 0.1);      // 15% : 4
        $this->assertEqualsWithDelta(68.25, $hasil['lemak'], 0.1);        // 25% : 9
        $this->assertEquals(1500, $hasil['natrium']);
        $this->assertEquals(30, $hasil['serat']);
    }

    public function test_pembagian_kalori_per_waktu_makan_sesuai_tabel_4_5(): void
    {
        // Nilai awal tabel pembagian_makan (dari migrasi): 20 / 12,5 / 30 / 12,5 / 25
        $hasil = $this->hitung([
            'jenis_kelamin' => 'L', 'tinggi_badan' => 165, 'berat_badan' => 60,
            'umur' => 35, 'aktivitas' => 'berat',
        ]);

        $persen = array_column($hasil['per_waktu'], 'persen', 'key');
        $this->assertEquals(20, $persen['pagi']);
        $this->assertEquals(12.5, $persen['selingan-siang']);
        $this->assertEquals(30, $persen['siang']);
        $this->assertEquals(12.5, $persen['selingan-sore']);
        $this->assertEquals(25, $persen['malam']);
        $this->assertEqualsWithDelta(100.0, array_sum($persen), 0.001);

        // Kalori per waktu makan = persentase x 2457 kkal
        $kalori = array_column($hasil['per_waktu'], 'kalori', 'key');
        $this->assertEqualsWithDelta(491, $kalori['pagi'], 1);
        $this->assertEqualsWithDelta(307, $kalori['selingan-siang'], 1);
        $this->assertEqualsWithDelta(737, $kalori['siang'], 1);
        $this->assertEqualsWithDelta(307, $kalori['selingan-sore'], 1);
        $this->assertEqualsWithDelta(614, $kalori['malam'], 1);
    }
}
