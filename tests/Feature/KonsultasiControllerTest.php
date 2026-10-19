<?php

namespace Tests\Feature;

use App\Models\{Konsultasi, Pasien};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatDataUji;
use Tests\TestCase;

/**
 * Alur konsultasi: isi data pasien (proses) -> hasil rekomendasi MOORA -> simpan -> riwayat.
 */
class KonsultasiControllerTest extends TestCase
{
    use RefreshDatabase, BuatDataUji;

    /** Menyiapkan penyakit + bobot, menu 5 waktu makan, dan satu pasien. */
    private function siapkan(): array
    {
        $penyakit = $this->buatPenyakit();
        $this->buatMenuSemuaWaktu();
        $pasien = $this->buatPasien(['penyakit_id' => $penyakit->getKey(), 'berat_badan' => 60]);

        return [$pasien, $penyakit];
    }

    /** Data sementara (session) seperti hasil langkah "proses". */
    private function sessionPending(Pasien $pasien, array $o = []): array
    {
        return ["konsultasi_pending.{$pasien->getKey()}" => array_merge([
            'berat_badan' => 75, 'tinggi_badan' => 160, 'aktivitas' => 'sedang',
            'penyakit_id' => $pasien->id_penyakit, 'gdp' => 140,
        ], $o)];
    }

    public function test_halaman_daftar_pasien_konsultasi_dapat_dibuka(): void
    {
        $this->actingAs($this->akunPetugasGizi())->get(route('petugasgizi.konsultasi.index'))->assertOk();
    }

    public function test_form_konsultasi_tanpa_memilih_pasien_diarahkan_kembali(): void
    {
        $this->actingAs($this->akunPetugasGizi())
            ->get(route('petugasgizi.konsultasi.create'))
            ->assertRedirect(route('petugasgizi.konsultasi.index'));
    }

    public function test_form_konsultasi_pasien_dapat_dibuka(): void
    {
        [$pasien] = $this->siapkan();

        $this->actingAs($this->akunPetugasGizi())
            ->get(route('petugasgizi.konsultasi.create', ['pasien_id' => $pasien->getKey()]))
            ->assertOk();
    }

    public function test_proses_menyimpan_data_sementara_tanpa_mengubah_data_pasien(): void
    {
        [$pasien, $penyakit] = $this->siapkan();

        $this->actingAs($this->akunPetugasGizi())
            ->post(route('petugasgizi.konsultasi.proses'), [
                'pasien_id' => $pasien->getKey(), 'berat_badan' => 75, 'tinggi_badan' => 160,
                'aktivitas' => 'sedang', 'penyakit_id' => $penyakit->getKey(), 'gdp' => 140,
            ])
            ->assertRedirect(route('petugasgizi.konsultasi.hasil', ['pasien_id' => $pasien->getKey()]));

        $this->assertNotNull(session("konsultasi_pending.{$pasien->getKey()}"));
        // Data master pasien belum berubah sebelum konsultasi disimpan
        $this->assertEquals(60, $pasien->fresh()->berat_badan);
    }

    public function test_gdp_wajib_diisi_dan_harus_lebih_dari_nol(): void
    {
        [$pasien] = $this->siapkan();
        $dasar = ['pasien_id' => $pasien->getKey(), 'berat_badan' => 75, 'tinggi_badan' => 160, 'aktivitas' => 'sedang'];

        $this->actingAs($this->akunPetugasGizi())
            ->post(route('petugasgizi.konsultasi.proses'), $dasar)
            ->assertSessionHasErrors('gdp');

        $this->actingAs($this->akunPetugasGizi())
            ->post(route('petugasgizi.konsultasi.proses'), $dasar + ['gdp' => 0])
            ->assertSessionHasErrors('gdp');
    }

    public function test_aktivitas_di_luar_lima_level_ditolak(): void
    {
        [$pasien] = $this->siapkan();

        $this->actingAs($this->akunPetugasGizi())
            ->post(route('petugasgizi.konsultasi.proses'), [
                'pasien_id' => $pasien->getKey(), 'berat_badan' => 75, 'tinggi_badan' => 160,
                'aktivitas' => 'bebas', 'gdp' => 100,
            ])
            ->assertSessionHasErrors('aktivitas');
    }

    public function test_halaman_hasil_rekomendasi_moora_dapat_dibuka(): void
    {
        [$pasien] = $this->siapkan();

        $this->withSession($this->sessionPending($pasien))
            ->actingAs($this->akunPetugasGizi())
            ->get(route('petugasgizi.konsultasi.hasil', ['pasien_id' => $pasien->getKey()]))
            ->assertOk();
    }

    public function test_halaman_detail_perhitungan_moora_dapat_dibuka(): void
    {
        [$pasien] = $this->siapkan();

        $this->withSession($this->sessionPending($pasien))
            ->actingAs($this->akunPetugasGizi())
            ->get(route('petugasgizi.konsultasi.detail', ['pasien_id' => $pasien->getKey()]))
            ->assertOk();
    }

    public function test_simpan_tanpa_mengisi_data_konsultasi_lebih_dulu_ditolak(): void
    {
        [$pasien] = $this->siapkan();

        $this->actingAs($this->akunPetugasGizi())
            ->post(route('petugasgizi.konsultasi.store'), ['pasien_id' => $pasien->getKey()])
            ->assertRedirect(route('petugasgizi.konsultasi.create', ['pasien_id' => $pasien->getKey()]));

        $this->assertDatabaseCount('konsultasi', 0);
    }

    public function test_simpan_konsultasi_menyimpan_hasil_moora_dan_memperbarui_data_pasien(): void
    {
        [$pasien] = $this->siapkan();
        $petugas = $this->akunPetugasGizi();

        $this->withSession($this->sessionPending($pasien))
            ->actingAs($petugas)
            ->post(route('petugasgizi.konsultasi.store'), [
                'pasien_id' => $pasien->getKey(), 'catatan' => 'Kontrol bulan depan',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('konsultasi', 1);
        $konsultasi = Konsultasi::first();

        $this->assertSame($pasien->getKey(), $konsultasi->no_erm);          // kunci pasien = NIK
        $this->assertSame($petugas->getKey(), $konsultasi->nip);              // kunci user = NIP
        $this->assertMatchesRegularExpression('/^KS-\d{8}-\d{3}$/', $konsultasi->id_konsultasi);   // kode buatan, bukan auto increment
        $this->assertEquals(140, $konsultasi->gdp);
        $this->assertEquals(75, $konsultasi->snap_berat_badan);
        $this->assertSame('sedang', $konsultasi->snap_aktivitas);
        $this->assertSame('Kontrol bulan depan', $konsultasi->catatan);

        // 5 waktu makan x 2 menu = 10 baris hasil, dan detail MOORA (10 menu x 6 kriteria = 60 baris)
        $this->assertDatabaseCount('konsultasi_menu', 10);
        $this->assertDatabaseCount('perhitungan_moora', 60);

        // Data master pasien baru berubah setelah konsultasi disimpan
        $this->assertEquals(75, $pasien->fresh()->berat_badan);
        $this->assertEquals('sedang', $pasien->fresh()->aktivitas);
    }

    public function test_halaman_riwayat_konsultasi_dapat_dibuka(): void
    {
        [$pasien] = $this->siapkan();
        $petugas = $this->akunPetugasGizi();

        $this->withSession($this->sessionPending($pasien))
            ->actingAs($petugas)
            ->post(route('petugasgizi.konsultasi.store'), ['pasien_id' => $pasien->getKey()]);

        $konsultasi = Konsultasi::firstOrFail();

        $this->actingAs($petugas)->get(route('petugasgizi.riwayat.show', $konsultasi))->assertOk();
        $this->actingAs($petugas)->get(route('petugasgizi.riwayat.detail', $konsultasi))->assertOk();
    }

    public function test_kepala_gizi_tidak_dapat_mengakses_konsultasi(): void
    {
        $this->actingAs($this->akunKepalaGizi())
            ->get(route('petugasgizi.konsultasi.index'))
            ->assertRedirect('/kepala-gizi/dashboard');
    }
}
