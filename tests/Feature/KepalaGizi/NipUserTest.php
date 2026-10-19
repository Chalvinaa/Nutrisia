<?php

namespace Tests\Feature\KepalaGizi;

use App\Models\Konsultasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatDataUji;
use Tests\TestCase;

class NipUserTest extends TestCase
{
    use RefreshDatabase, BuatDataUji;

    private function data(array $o = []): array
    {
        return array_merge([
            'nama' => 'Petugas Baru', 'nip' => '199707072022012005', 'username' => 'petugas.baru',
            'email' => 'petugas.baru@puskesmas.test', 'role' => 'Petugas Gizi',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ], $o);
    }

    public function test_nip_menjadi_kunci_utama_akun_dan_email_tetap_unik_untuk_login(): void
    {
        $this->actingAs($this->akunKepalaGizi())->post(route('kepalagizi.users.store'), $this->data())->assertRedirect(route('kepalagizi.users.index'));

        $u = User::find('199707072022012005');                      // dicari lewat NIP
        $this->assertNotNull($u);
        $this->assertSame('nip', $u->getKeyName());
        $this->assertSame('petugas.baru@puskesmas.test', $u->email);

        // login tetap memakai email + password
        auth()->logout();
        $this->post('/login', ['email' => 'petugas.baru@puskesmas.test', 'password' => 'rahasia123'])->assertRedirect();
        $this->assertAuthenticatedAs($u);
        $this->assertSame('199707072022012005', auth()->id());
    }

    public function test_nip_wajib_18_digit_angka_dan_tidak_boleh_kembar(): void
    {
        $kepala = $this->akunKepalaGizi();
        foreach (['', '12345', '19970707202201200X', '1997070720220120055'] as $salah) {
            $this->actingAs($kepala)->post(route('kepalagizi.users.store'), $this->data(['nip' => $salah]))->assertSessionHasErrors('nip');
        }
        $this->actingAs($kepala)->post(route('kepalagizi.users.store'), $this->data(['nip' => $kepala->nip, 'username' => 'lain', 'email' => 'lain@puskesmas.test']))
            ->assertSessionHasErrors('nip');
        $this->assertSame(1, User::count());
    }

    public function test_mengubah_nip_ikut_memperbarui_riwayat_konsultasi(): void
    {
        $kepala = $this->akunKepalaGizi();
        $petugas = $this->akunPetugasGizi();
        $pasien = $this->buatPasien();
        Konsultasi::create([
            'no_erm' => $pasien->getKey(), 'nip' => $petugas->getKey(), 'snap_tanggal_lahir' => '1980-01-01', 'gdp' => 150, 'bmi' => 22, 'status_gizi' => 'Normal',
            'kebutuhan_kalori' => 1750, 'keb_karbohidrat' => 262, 'keb_protein' => 65, 'keb_lemak' => 48, 'keb_natrium' => 1500, 'keb_serat' => 30,
        ]);

        $this->actingAs($kepala)->put(route('kepalagizi.users.update', $petugas), [
            'nama' => $petugas->name, 'nip' => '199808082023012006', 'username' => $petugas->username, 'email' => $petugas->email, 'role' => 'Petugas Gizi',
        ])->assertRedirect();

        $this->assertSame(1, Konsultasi::where('nip', '199808082023012006')->count());   // riwayat ikut pindah (ON UPDATE CASCADE)
        $this->assertSame(0, Konsultasi::where('nip', $petugas->getKey())->count());
    }

    public function test_akun_dengan_nip_sementara_ditandai_pada_daftar_user(): void
    {
        $kepala = $this->akunKepalaGizi();
        $lama = $this->akunPetugasGizi();
        \DB::table('user')->where('nip', $lama->nip)->update(['nip' => 'TEMP-0001']);

        $this->actingAs($kepala)->get(route('kepalagizi.users.index'))->assertOk()->assertSee('TEMP-0001')->assertSee('belum diisi');
        $this->actingAs($kepala)->get(route('kepalagizi.users.edit', 'TEMP-0001'))->assertOk()->assertSee('NIP belum diisi');
    }
}
