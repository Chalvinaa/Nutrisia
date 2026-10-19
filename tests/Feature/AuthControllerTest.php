<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatDataUji;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase, BuatDataUji;

    public function test_halaman_login_dapat_ditampilkan(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_kepala_gizi_login_diarahkan_ke_dashboard_kepala_gizi(): void
    {
        $kepalaGizi = $this->akunKepalaGizi();

        $this->post('/login', ['email' => $kepalaGizi->email, 'password' => 'rahasia123'])
            ->assertRedirect('/kepala-gizi/dashboard');

        $this->assertAuthenticatedAs($kepalaGizi);
    }

    public function test_petugas_gizi_login_diarahkan_ke_dashboard_petugas_gizi(): void
    {
        $petugas = $this->akunPetugasGizi();

        $this->post('/login', ['email' => $petugas->email, 'password' => 'rahasia123'])
            ->assertRedirect('/petugas-gizi/dashboard');

        $this->assertAuthenticatedAs($petugas);
    }

    public function test_login_dengan_password_salah_ditolak(): void
    {
        $petugas = $this->akunPetugasGizi();

        $this->from('/')->post('/login', ['email' => $petugas->email, 'password' => 'salah-total'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_dengan_email_tidak_terdaftar_ditolak(): void
    {
        $this->post('/login', ['email' => 'tidak.ada@nutrisia.test', 'password' => 'apa-saja'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_dapat_login(): void
    {
        $petugas = $this->akunPetugasGizi(['is_active' => false]);

        $this->post('/login', ['email' => $petugas->email, 'password' => 'rahasia123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_tanpa_mengisi_form_menampilkan_pesan_validasi(): void
    {
        $this->post('/login', [])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_pengguna_dapat_logout(): void
    {
        $petugas = $this->akunPetugasGizi();

        $this->actingAs($petugas)->post('/logout')->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
