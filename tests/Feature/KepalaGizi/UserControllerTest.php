<?php

namespace Tests\Feature\KepalaGizi;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\BuatDataUji;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase, BuatDataUji;

    public function test_kepala_gizi_dapat_membuka_manajemen_user(): void
    {
        $this->actingAs($this->akunKepalaGizi())->get(route('kepalagizi.users.index'))->assertOk();
    }

    public function test_kepala_gizi_dapat_menambah_akun_dan_password_tersimpan_sebagai_hash(): void
    {
        $this->actingAs($this->akunKepalaGizi())
            ->post(route('kepalagizi.users.store'), [
                'nama' => 'Dewi Lestari', 'nip' => '199505052020122003', 'username' => 'dewi', 'email' => 'dewi@puskesmas.test',
                'role' => 'petugas_gizi', 'password' => 'sandi-rahasia',
            ])
            ->assertRedirect(route('kepalagizi.users.index'));

        $user = User::where('email', 'dewi@puskesmas.test')->firstOrFail();
        $this->assertSame('petugas_gizi', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('sandi-rahasia', $user->password));
        $this->assertNotSame('sandi-rahasia', $user->password);
    }

    public function test_email_dan_username_tidak_boleh_kembar(): void
    {
        $ada = $this->akunPetugasGizi();

        $this->actingAs($this->akunKepalaGizi())
            ->post(route('kepalagizi.users.store'), [
                'nama' => 'Kembar', 'nip' => $ada->nip, 'username' => $ada->username, 'email' => $ada->email,
                'role' => 'petugas_gizi', 'password' => 'sandi-rahasia',
            ])
            ->assertSessionHasErrors(['nip', 'username', 'email']);
    }

    public function test_password_minimal_6_karakter(): void
    {
        $this->actingAs($this->akunKepalaGizi())
            ->post(route('kepalagizi.users.store'), [
                'nama' => 'Pendek', 'nip' => '199606062021122004', 'username' => 'pendek', 'email' => 'pendek@puskesmas.test',
                'role' => 'petugas_gizi', 'password' => '123',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_kepala_gizi_aktif_terakhir_tidak_dapat_diubah_perannya(): void
    {
        $kepalaGizi = $this->akunKepalaGizi();

        $this->actingAs($kepalaGizi)
            ->put(route('kepalagizi.users.update', $kepalaGizi), [
                'nama' => $kepalaGizi->name, 'nip' => $kepalaGizi->nip, 'username' => $kepalaGizi->username,
                'email' => $kepalaGizi->email, 'role' => 'petugas_gizi',
            ])
            ->assertSessionHasErrors('role');

        $this->assertSame('kepala_gizi', $kepalaGizi->fresh()->role);
    }

    public function test_petugas_gizi_tidak_dapat_mengelola_user(): void
    {
        $this->actingAs($this->akunPetugasGizi())
            ->get(route('kepalagizi.users.index'))
            ->assertRedirect('/petugas-gizi/dashboard');
    }
}
