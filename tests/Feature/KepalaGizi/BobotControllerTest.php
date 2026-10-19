<?php

namespace Tests\Feature\KepalaGizi;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatDataUji;
use Tests\TestCase;

class BobotControllerTest extends TestCase
{
    use RefreshDatabase, BuatDataUji;

    public function test_halaman_edit_bobot_mengunci_pilihan_penyakit(): void
    {
        $penyakit = $this->buatPenyakit('Hipertensi');

        $html = $this->actingAs($this->akunKepalaGizi())
            ->get(route('kepalagizi.bobot.edit', $penyakit->getKey()))
            ->assertOk()
            ->assertSee('Edit Bobot')
            ->assertSee('Penyakit tidak dapat diganti saat mengubah bobot.')
            ->getContent();

        // Pilihan penyakit tampil tetapi dinonaktifkan; nilainya dikirim lewat input tersembunyi
        $this->assertMatchesRegularExpression('/<select[^>]*\bdisabled\b/', $html);
        $this->assertStringContainsString('<input type="hidden" name="penyakit_id" value="'.$penyakit->getKey().'">', $html);
    }

    public function test_bobot_tetap_tersimpan_saat_ubah_dan_penyakit_tidak_bisa_dipindah(): void
    {
        $hipertensi = $this->buatPenyakit('Hipertensi');
        $lain       = $this->buatPenyakit('Dislipidemia');
        $kriteria   = $this->buatKriteria();

        $kepentingan = [];
        $tipe = [];
        foreach (['kalori' => 6, 'karbohidrat' => 6, 'protein' => 6, 'lemak' => 3, 'natrium' => 8, 'serat' => 5] as $kode => $n) {
            $kepentingan[$kriteria[$kode]->getKey()] = $n;
            $tipe[$kriteria[$kode]->getKey()] = in_array($kode, ['protein', 'serat'], true) ? 'benefit' : 'cost';
        }

        // Form mencoba mengirim penyakit lain: harus diabaikan, yang berubah tetap penyakit pada alamat halaman
        $this->actingAs($this->akunKepalaGizi())
            ->put(route('kepalagizi.bobot.update', $hipertensi->getKey()), [
                'penyakit_id' => $lain->getKey(), 'kepentingan' => $kepentingan, 'tipe' => $tipe,
            ])
            ->assertRedirect(route('kepalagizi.bobot.index'));

        $bobot = $hipertensi->fresh()->kriteria->pluck('pivot.bobot', 'id_kriteria')->map(fn ($b) => (float) $b);
        $this->assertEqualsWithDelta(1.0, $bobot->sum(), 0.0001);
        $this->assertEqualsWithDelta(0.23, $bobot['natrium'], 0.0001);   // 8/34 = 0,235 -> 0,23

        // Bobot penyakit lain tidak ikut berubah (kalori tetap 0,20 dari data awal)
        $this->assertEqualsWithDelta(0.20, (float) $lain->fresh()->kriteria->firstWhere('id_kriteria', 'kalori')->pivot->bobot, 0.0001);
    }
}
