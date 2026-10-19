<?php

namespace Tests\Feature;

use App\Models\Pasien;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatDataUji;
use Tests\TestCase;

class PasienControllerTest extends TestCase
{
    use RefreshDatabase, BuatDataUji;

    private function dataPasienValid(array $override = []): array
    {
        return array_merge([
            'nama' => 'Siti Aminah', 'no_erm' => '00012345', 'nik' => '1371010101800001',
            'jenis_kelamin' => 'P', 'tanggal_lahir' => '1980-01-01',
            'berat_badan' => 62, 'tinggi_badan' => 158, 'aktivitas' => 'ringan',
        ], $override);
    }

    public function test_petugas_gizi_dapat_membuka_daftar_pasien(): void
    {
        $this->buatPasien(['nama' => 'Budi Santoso']);

        $this->actingAs($this->akunPetugasGizi())
            ->get(route('petugasgizi.pasien.index'))
            ->assertOk()
            ->assertSee('Budi Santoso');
    }

    public function test_petugas_gizi_dapat_menambah_pasien_dan_umur_dihitung_dari_tanggal_lahir(): void
    {
        $this->actingAs($this->akunPetugasGizi())
            ->post(route('petugasgizi.pasien.store'), $this->dataPasienValid())
            ->assertRedirect(route('petugasgizi.pasien.index'));

        $this->assertDatabaseHas('pasien', ['nama' => 'Siti Aminah', 'nik' => '1371010101800001']);

        $umurSeharusnya = \Carbon\Carbon::parse('1980-01-01')->age;
        $this->assertSame($umurSeharusnya, (int) Pasien::where('nik', '1371010101800001')->first()->umur);
    }

    public function test_nik_harus_16_digit(): void
    {
        $this->actingAs($this->akunPetugasGizi())
            ->post(route('petugasgizi.pasien.store'), $this->dataPasienValid(['nik' => '12345']))
            ->assertSessionHasErrors('nik');

        $this->assertDatabaseCount('pasien', 0);
    }

    public function test_nik_tidak_boleh_sama_dengan_pasien_lain(): void
    {
        $this->buatPasien(['nik' => '1371010101800001']);

        $this->actingAs($this->akunPetugasGizi())
            ->post(route('petugasgizi.pasien.store'), $this->dataPasienValid())
            ->assertSessionHasErrors('nik');

        $this->assertDatabaseCount('pasien', 1);
    }

    public function test_tanggal_lahir_tidak_boleh_di_masa_depan(): void
    {
        $besok = now()->addDay()->toDateString();

        $this->actingAs($this->akunPetugasGizi())
            ->post(route('petugasgizi.pasien.store'), $this->dataPasienValid(['tanggal_lahir' => $besok]))
            ->assertSessionHasErrors('tanggal_lahir');
    }

    public function test_berat_dan_tinggi_badan_yang_tidak_wajar_ditolak(): void
    {
        $this->actingAs($this->akunPetugasGizi())
            ->post(route('petugasgizi.pasien.store'), $this->dataPasienValid(['berat_badan' => 500, 'tinggi_badan' => 10]))
            ->assertSessionHasErrors(['berat_badan', 'tinggi_badan']);
    }

    public function test_petugas_gizi_dapat_memperbarui_data_pasien(): void
    {
        $pasien = $this->buatPasien(['berat_badan' => 65]);

        $this->actingAs($this->akunPetugasGizi())
            ->put(route('petugasgizi.pasien.update', $pasien), $this->dataPasienValid([
                'no_erm' => $pasien->no_erm, 'nik' => $pasien->nik, 'berat_badan' => 70,
            ]))
            ->assertRedirect(route('petugasgizi.pasien.index'));

        $this->assertEquals(70, $pasien->fresh()->berat_badan);
    }

    public function test_kepala_gizi_tidak_dapat_menambah_pasien(): void
    {
        $this->actingAs($this->akunKepalaGizi())
            ->post(route('petugasgizi.pasien.store'), $this->dataPasienValid())
            ->assertRedirect('/kepala-gizi/dashboard');

        $this->assertDatabaseCount('pasien', 0);
    }
}
