<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatDataUji;
use Tests\TestCase;

class DashboardPetugasGiziTest extends TestCase
{
    use RefreshDatabase, BuatDataUji;

    public function test_dashboard_tanpa_pasien_menampilkan_pesan_kosong_pada_grafik(): void
    {
        $this->actingAs($this->akunPetugasGizi())
            ->get('/petugas-gizi/dashboard')
            ->assertOk()
            ->assertSee('Sebaran Umur per Penyakit Penyerta')
            ->assertSee('Belum ada data pasien untuk ditampilkan.');
    }

    public function test_grafik_garis_umur_per_penyakit_dihitung_dari_pasien_terdaftar(): void
    {
        $hipertensi = $this->buatPenyakit('Hipertensi');

        $this->buatPasien(['umur' => 45, 'jenis_kelamin' => 'L', 'penyakit_id' => $hipertensi->getKey()]);
        $this->buatPasien(['umur' => 72, 'jenis_kelamin' => 'L', 'penyakit_id' => $hipertensi->getKey()]);
        $this->buatPasien(['umur' => 72, 'jenis_kelamin' => 'P', 'penyakit_id' => null]);

        $resp = $this->actingAs($this->akunPetugasGizi())->get('/petugas-gizi/dashboard');

        $resp->assertOk()
            ->assertSee('40–49')
            ->assertSee('≥ 70')
            ->assertSee('Tanpa Penyakit Penyerta')
            ->assertSee('<polyline', false);       // satu garis untuk tiap penyakit

        // Data yang dikirim ke tampilan: 72 tahun masuk kelompok "≥ 70" (indeks 4)
        $sebaran = $resp->viewData('sebaranUmur');
        $this->assertSame(['< 40', '40–49', '50–59', '60–69', '≥ 70'], $sebaran['kelompok']);
        $hip = collect($sebaran['seri'])->firstWhere('nama', 'Hipertensi');
        $tanpa = collect($sebaran['seri'])->firstWhere('nama', 'Tanpa Penyakit Penyerta');
        $this->assertSame([0, 1, 0, 0, 1], $hip['nilai']);
        $this->assertSame([0, 0, 0, 0, 1], $tanpa['nilai']);
        // Dua penyakit (Hipertensi dan Tanpa Penyakit Penyerta) = dua garis pada grafik
        $this->assertSame(2, substr_count($resp->getContent(), '<polyline points="'));
    }

    public function test_dashboard_tidak_lagi_memuat_konsultasi_terbaru_dan_distribusi_penyakit(): void
    {
        $this->actingAs($this->akunPetugasGizi())
            ->get('/petugas-gizi/dashboard')
            ->assertOk()
            ->assertDontSee('Konsultasi Terbaru')
            ->assertDontSee('Distribusi Penyakit Penyerta')
            ->assertSee('Sebaran Umur per Penyakit Penyerta');
    }

    public function test_hanya_petugas_gizi_yang_dapat_membuka_dashboard_petugas_gizi(): void
    {
        $this->actingAs($this->akunKepalaGizi())->get('/petugas-gizi/dashboard')->assertRedirect();
    }
}
