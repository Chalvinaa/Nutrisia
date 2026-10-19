<?php

namespace Tests\Feature;

use App\Models\Konsultasi;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\BuatDataUji;
use Tests\TestCase;

class SnapTanggalLahirTest extends TestCase
{
    use RefreshDatabase, BuatDataUji;

    private function simpanKonsultasi(string $tglLahir): Konsultasi
    {
        $petugas = $this->akunPetugasGizi();
        $pasien = $this->buatPasien(['tanggal_lahir' => $tglLahir]);
        $this->actingAs($petugas)->post(route('petugasgizi.konsultasi.proses'), [
            'pasien_id' => $pasien->getKey(), 'berat_badan' => 60, 'tinggi_badan' => 160, 'aktivitas' => 'ringan', 'penyakit_id' => '', 'gdp' => 140,
        ])->assertRedirect();
        $this->post(route('petugasgizi.konsultasi.store'), ['pasien_id' => $pasien->getKey()])->assertRedirect();

        return Konsultasi::where('no_erm', $pasien->getKey())->firstOrFail();
    }

    public function test_kolom_snapshot_sejajar_dan_tidak_ada_snap_umur(): void
    {
        $this->assertTrue(Schema::hasColumn('konsultasi', 'snap_tanggal_lahir'));
        $this->assertFalse(Schema::hasColumn('konsultasi', 'snap_umur'));
    }

    public function test_konsultasi_menyalin_tanggal_lahir_dan_umur_dihitung_pada_tanggal_konsultasi(): void
    {
        $lahir = Carbon::today()->subYears(62)->subDays(10)->toDateString();
        $k = $this->simpanKonsultasi($lahir);

        $this->assertSame($lahir, $k->snap_tanggal_lahir->toDateString());
        $this->assertSame(62, $k->umurSaatKonsultasi());
    }

    public function test_umur_riwayat_tidak_ikut_berubah_saat_tanggal_lahir_pasien_dikoreksi(): void
    {
        $k = $this->simpanKonsultasi(Carbon::today()->subYears(62)->subDays(10)->toDateString());
        $k->pasien->update(['tanggal_lahir' => Carbon::today()->subYears(40)->toDateString()]);   // koreksi data pasien

        $this->assertSame(40, $k->pasien->fresh()->umur);                 // umur pasien sekarang mengikuti koreksi
        $this->assertSame(62, $k->fresh()->umurSaatKonsultasi());         // umur pada riwayat tetap
    }

    public function test_umur_saat_konsultasi_memakai_tanggal_konsultasi_bukan_hari_ini(): void
    {
        $k = $this->simpanKonsultasi('1960-06-15');
        $k->created_at = Carbon::parse('2020-06-14');   // sehari sebelum ulang tahun ke-60
        $this->assertSame(59, $k->umurSaatKonsultasi());
        $k->created_at = Carbon::parse('2020-06-15');   // tepat ulang tahun ke-60
        $this->assertSame(60, $k->umurSaatKonsultasi());
    }
}
