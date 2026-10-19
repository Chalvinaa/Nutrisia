<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatDataUji;
use Tests\TestCase;

class NamaPeranTest extends TestCase
{
    use RefreshDatabase, BuatDataUji;

    public function test_dashboard_menyapa_dengan_nama_akun_bukan_nama_peran(): void
    {
        $this->actingAs($this->akunPetugasGizi(['name' => 'Sari Dewi']))
            ->get('/petugas-gizi/dashboard')->assertOk()
            ->assertSee('Selamat datang, Sari Dewi')
            ->assertDontSee('Selamat datang, Petugas Gizi')
            ->assertDontSee('Selamat datang, Ahli Gizi');

        $this->actingAs($this->akunKepalaGizi(['name' => 'Budi Santoso']))
            ->get('/kepala-gizi/dashboard')->assertOk()
            ->assertSee('Selamat datang, Budi Santoso')
            ->assertDontSee('Selamat datang, Kepala Gizi')
            ->assertDontSee('Selamat datang, Operator');
    }

    public function test_label_peran_di_tampilan_memakai_petugas_gizi_dan_kepala_gizi(): void
    {
        $this->assertSame('Kepala Gizi', $this->akunKepalaGizi()->roleLabel());
        $this->assertSame('Petugas Gizi', $this->akunPetugasGizi()->roleLabel());
        $this->assertSame('Kepala Gizi dan Petugas Gizi', $this->akunKeduanya()->roleLabel());

        $this->actingAs($this->akunPetugasGizi())->get('/petugas-gizi/dashboard')
            ->assertSee('Petugas Gizi')->assertDontSee('Ahli Gizi');
        $this->actingAs($this->akunKepalaGizi())->get('/kepala-gizi/dashboard')
            ->assertSee('Kepala Gizi')->assertDontSee('Operator');
    }

    public function test_formulir_user_menawarkan_peran_dengan_nama_baru(): void
    {
        $this->actingAs($this->akunKepalaGizi())->get(route('kepalagizi.users.create'))
            ->assertOk()
            ->assertSee('Petugas Gizi')->assertSee('Kepala Gizi')
            ->assertSee('Kepala Gizi dan Petugas Gizi')
            ->assertDontSee('Ahli Gizi');
    }

    public function test_peran_dengan_nama_baru_tersimpan_sebagai_peran_internal(): void
    {
        $kepala = $this->akunKepalaGizi();
        foreach (['Kepala Gizi' => 'kepala_gizi', 'Petugas Gizi' => 'petugas_gizi', 'Kepala Gizi dan Petugas Gizi' => 'keduanya'] as $label => $internal) {
            $email = strtolower(str_replace([' ', '+'], ['', ''], $label)).'@uji.id';
            $this->actingAs($kepala)->post(route('kepalagizi.users.store'), [
                'nama' => 'Akun '.$label, 'nip' => '2000010120000'.str_pad((string) (crc32($label) % 100000), 5, '0', STR_PAD_LEFT), 'username' => 'u_'.substr(md5($label), 0, 6), 'email' => $email,
                'role' => $label, 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
            ])->assertRedirect(route('kepalagizi.users.index'));
            $this->assertSame($internal, User::where('email', $email)->value('role'));
        }
    }

    public function test_pesan_akun_nonaktif_menyebut_kepala_gizi(): void
    {
        $petugas = $this->akunPetugasGizi(['is_active' => false]);
        $this->post('/login', ['email' => $petugas->email, 'password' => 'rahasia123'])
            ->assertSessionHasErrors('email');
        $this->assertStringContainsString('Hubungi Kepala Gizi', collect(session('errors')->get('email'))->implode(' '));
    }
}
