<?php

namespace Tests\Feature\KepalaGizi;

use App\Models\Penyakit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatDataUji;
use Tests\TestCase;

/** Halaman daftar dan edit bobot harus menampilkan bobot dan jenis yang tersimpan (bukan 0,00 bawaan). */
class DaftarBobotTampilTest extends TestCase
{
    use RefreshDatabase, BuatDataUji;

    private function isian(): array
    {
        $kriteria = $this->buatKriteria();
        $kepentingan = []; $tipe = [];
        foreach (['kalori' => 6, 'karbohidrat' => 6, 'protein' => 5, 'lemak' => 3, 'natrium' => 3, 'serat' => 3] as $kode => $n) {
            $kepentingan[$kriteria[$kode]->getKey()] = $n;
            $tipe[$kriteria[$kode]->getKey()] = in_array($kode, ['kalori', 'karbohidrat', 'protein', 'serat'], true) ? 'benefit' : 'cost';
        }
        return [$kepentingan, $tipe];
    }

    public function test_daftar_bobot_menampilkan_bobot_dan_jenis_yang_tersimpan(): void
    {
        $kepala = $this->akunKepalaGizi();
        [$kepentingan, $tipe] = $this->isian();

        $gout = Penyakit::create(['nama' => 'Gout', 'aktif' => true]);
        $this->actingAs($kepala)->post(route('kepalagizi.bobot.store'), ['penyakit_id' => $gout->getKey(), 'kepentingan' => $kepentingan, 'tipe' => $tipe])
            ->assertRedirect(route('kepalagizi.bobot.index'));

        $html = $this->actingAs($kepala)->get(route('kepalagizi.bobot.index'))->assertOk()->getContent();

        // 6/26 = 0,23 ; 5/26 = 0,19 ; 3/26 = 0,12 / 0,12 / 0,11 (metode sisa terbesar, total 1,00)
        foreach (['0.23', '0.19', '0.12', '0.11'] as $angka) {
            $this->assertStringContainsString($angka, $html, "bobot {$angka} harus tampil pada daftar");
        }
        $this->assertStringContainsString('Σ 1.00', $html);
        $this->assertStringNotContainsString('Σ 0.00', $html);
    }

    public function test_daftar_bobot_penyakit_bawaan_tidak_menampilkan_nol(): void
    {
        $this->buatPenyakit('Hipertensi');    // bobot data awal: 0,20 0,20 0,15 0,15 0,15 0,15

        $html = $this->actingAs($this->akunKepalaGizi())->get(route('kepalagizi.bobot.index'))->assertOk()->getContent();

        $this->assertStringContainsString('0.20', $html);
        $this->assertStringContainsString('0.15', $html);
        $this->assertStringNotContainsString('Σ 0.00', $html);
    }

    public function test_halaman_edit_menampilkan_nama_penyakit_yang_benar_pada_pilihan_penyakit(): void
    {
        $this->buatPenyakit('Hipertensi');
        $gout = $this->buatPenyakit('Gout');

        $html = $this->actingAs($this->akunKepalaGizi())->get(route('kepalagizi.bobot.edit', $gout->getKey()))->assertOk()->getContent();

        // pilihan penyakit memuat semua penyakit dan yang terpilih adalah Gout
        $this->assertStringContainsString('<option value="'.$gout->getKey().'" selected', $html);
        $this->assertMatchesRegularExpression('/<option value="[^"]+"[^>]*>Hipertensi<\/option>/', $html);
    }
}
