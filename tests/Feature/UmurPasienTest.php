<?php

namespace Tests\Feature;

use App\Models\Pasien;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\BuatDataUji;
use Tests\TestCase;

class UmurPasienTest extends TestCase
{
    use RefreshDatabase, BuatDataUji;

    public function test_umur_tidak_disimpan_dan_dihitung_dari_tanggal_lahir(): void
    {
        $this->assertFalse(Schema::hasColumn('pasien', 'umur'));
        $this->assertTrue(Schema::hasColumn('pasien', 'tanggal_lahir'));

        $p = $this->buatPasien(['tanggal_lahir' => '1956-03-15']);
        $this->assertSame(Carbon::parse('1956-03-15')->age, $p->fresh()->umur);
    }

    public function test_umur_ikut_berubah_saat_tanggal_lahir_diubah_tanpa_menyimpan_umur(): void
    {
        $p = $this->buatPasien(['tanggal_lahir' => Carbon::today()->subYears(39)->subDays(5)->toDateString()]);
        $this->assertSame(39, $p->fresh()->umur);

        $p->update(['tanggal_lahir' => Carbon::today()->subYears(41)->subDays(5)->toDateString()]);
        $this->assertSame(41, $p->fresh()->umur);
    }

    public function test_tanggal_lahir_wajib_diisi_pada_tabel_pasien(): void
    {
        $this->expectException(\Illuminate\Database\QueryException::class);
        $this->buatPasien(['tanggal_lahir' => null]);
    }
}
