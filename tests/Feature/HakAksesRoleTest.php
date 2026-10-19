<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatDataUji;
use Tests\TestCase;

/**
 * Pengujian pembatasan akses berbasis peran (middleware EnsureUserRole).
 */
class HakAksesRoleTest extends TestCase
{
    use RefreshDatabase, BuatDataUji;

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/kepala-gizi/dashboard')->assertRedirect(route('login'));
        $this->get('/petugas-gizi/dashboard')->assertRedirect(route('login'));
    }

    public function test_kepala_gizi_dapat_membuka_dashboard_kepala_gizi(): void
    {
        $this->actingAs($this->akunKepalaGizi())->get('/kepala-gizi/dashboard')->assertOk();
    }

    public function test_petugas_gizi_dapat_membuka_dashboard_petugas_gizi(): void
    {
        $this->actingAs($this->akunPetugasGizi())->get('/petugas-gizi/dashboard')->assertOk();
    }

    public function test_petugas_gizi_tidak_dapat_membuka_area_kepala_gizi(): void
    {
        $this->actingAs($this->akunPetugasGizi())
            ->get('/kepala-gizi/dashboard')
            ->assertRedirect('/petugas-gizi/dashboard');
    }

    public function test_kepala_gizi_tidak_dapat_membuka_area_petugas_gizi(): void
    {
        $this->actingAs($this->akunKepalaGizi())
            ->get('/petugas-gizi/dashboard')
            ->assertRedirect('/kepala-gizi/dashboard');
    }

    public function test_akun_peran_ganda_dapat_membuka_kedua_area(): void
    {
        $ganda = $this->akunKeduanya();

        $this->actingAs($ganda)->get('/kepala-gizi/dashboard')->assertOk();
        $this->actingAs($ganda)->get('/petugas-gizi/dashboard')->assertOk();
    }

    public function test_akun_yang_dinonaktifkan_saat_sesi_berjalan_dikeluarkan(): void
    {
        $petugas = $this->akunPetugasGizi(['is_active' => false]);

        $this->actingAs($petugas)->get('/petugas-gizi/dashboard')->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
