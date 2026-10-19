<?php

namespace Tests\Feature\KepalaGizi;

use App\Models\Menu;
use App\Models\PembagianMakan;
use App\Services\SpreadsheetReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatDataUji;
use Tests\TestCase;

class EksporMenuTest extends TestCase
{
    use RefreshDatabase, BuatDataUji;

    private function baca($resp): array
    {
        $tmp = tempnam(sys_get_temp_dir(), 'ekspor').'.xlsx';
        file_put_contents($tmp, $resp->getContent());
        $rows = app(SpreadsheetReader::class)->baca($tmp, 'xlsx');
        @unlink($tmp);

        return $rows;
    }

    public function test_satu_berkas_hanya_memuat_satu_waktu_makan_aktif_dan_nonaktif(): void
    {
        $this->buatMenuSemuaWaktu();                                   // 2 menu per waktu makan
        $siang = Menu::where('waktu_makan', 'siang')->urutKode()->first();
        $siang->update(['aktif' => false]);                            // satu menu siang dinonaktifkan

        $resp = $this->actingAs($this->akunKepalaGizi())->get(route('kepalagizi.menu.export', 'siang'));

        $resp->assertOk();
        $this->assertStringContainsString('spreadsheetml.sheet', $resp->headers->get('Content-Type'));
        $label = PembagianMakan::where('waktu_makan', 'siang')->value('label');
        $this->assertStringContainsString('Menu-'.\Illuminate\Support\Str::slug($label).'-', $resp->headers->get('Content-Disposition'));

        $rows = $this->baca($resp);
        $this->assertSame(['Kode', 'Nama Menu', 'Kalori (kkal)', 'Karbohidrat (g)', 'Protein (g)', 'Lemak (g)', 'Natrium (mg)', 'Serat (g)', 'Status'], $rows[0]);
        $this->assertCount(3, $rows, 'judul + 2 menu siang saja (waktu makan lain tidak ikut)');

        $statusPerKode = collect(array_slice($rows, 1))->pluck(8, 0)->all();
        $this->assertSame('Nonaktif', $statusPerKode[$siang->id_menu]);
        $this->assertContains('Aktif', $statusPerKode);
        foreach (array_slice($rows, 1) as $r) {
            $this->assertStringStartsWith('MS', $r[0], 'semua kode berawalan waktu makan siang');
        }
    }

    public function test_setiap_waktu_makan_menghasilkan_berkas_sendiri(): void
    {
        $this->buatMenuSemuaWaktu();
        $this->actingAs($this->akunKepalaGizi());

        $nama = [];
        foreach (array_keys(Menu::WAKTU) as $waktu) {
            $resp = $this->get(route('kepalagizi.menu.export', $waktu))->assertOk();
            $this->assertCount(3, $this->baca($resp));
            $nama[] = $resp->headers->get('Content-Disposition');
        }
        $this->assertCount(5, array_unique($nama), 'lima waktu makan = lima nama berkas berbeda');
    }

    public function test_waktu_makan_tidak_dikenal_ditolak(): void
    {
        $this->actingAs($this->akunKepalaGizi())->get(route('kepalagizi.menu.export', 'tengah-malam'))->assertNotFound();
    }

    public function test_hanya_kepala_gizi_yang_dapat_mengunduh(): void
    {
        $this->actingAs($this->akunPetugasGizi())->get(route('kepalagizi.menu.export', 'pagi'))->assertRedirect();
    }

    public function test_halaman_data_menu_hanya_punya_tombol_import_tanpa_tombol_unduh(): void
    {
        // Unduh/cetak dilakukan dari halaman Laporan, sehingga daftar menu hanya menyediakan Import dan Tambah Menu
        $this->actingAs($this->akunKepalaGizi())
            ->get(route('kepalagizi.menu.index', 'siang'))
            ->assertOk()
            ->assertSee('Import Excel')
            ->assertSee('Tambah Menu')
            ->assertDontSee('Unduh Excel');
    }
}
