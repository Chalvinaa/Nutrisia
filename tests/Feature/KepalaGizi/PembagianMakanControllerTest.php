<?php

namespace Tests\Feature\KepalaGizi;

use App\Models\PembagianMakan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatDataUji;
use Tests\TestCase;

class PembagianMakanControllerTest extends TestCase
{
    use RefreshDatabase, BuatDataUji;

    /** Baris form dari data saat ini; $ubah = [waktu_makan => persentase baru]. */
    private function barisForm(array $ubah = []): array
    {
        return PembagianMakan::orderBy('urutan')->get()->map(fn ($r) => [
            'id' => $r->getKey(), 'label' => $r->label, 'kode_prefix' => $r->kode_prefix,
            'persentase' => $ubah[$r->waktu_makan] ?? $r->persentase, 'aktif' => 1,
        ])->all();
    }

    public function test_nilai_awal_pembagian_makan_sesuai_tabel_4_5(): void
    {
        $nilai = PembagianMakan::orderBy('urutan')->pluck('persentase', 'waktu_makan')->map(fn ($v) => (float) $v)->all();

        $this->assertSame(
            ['pagi' => 20.0, 'selingan-siang' => 12.5, 'siang' => 30.0, 'selingan-sore' => 12.5, 'malam' => 25.0],
            $nilai
        );
    }

    public function test_kepala_gizi_dapat_membuka_halaman_pembagian_makan(): void
    {
        $this->actingAs($this->akunKepalaGizi())->get(route('kepalagizi.pembagian-makan.index'))->assertOk();
        $this->actingAs($this->akunKepalaGizi())->get(route('kepalagizi.pembagian-makan.edit'))->assertOk();
    }

    public function test_total_persentase_aktif_harus_tepat_100(): void
    {
        $this->actingAs($this->akunKepalaGizi())
            ->put(route('kepalagizi.pembagian-makan.update'), ['rows' => $this->barisForm(['pagi' => 25])])
            ->assertSessionHasErrors('rows');

        $this->assertEquals(20, (float) PembagianMakan::where('waktu_makan', 'pagi')->value('persentase'));
    }

    public function test_kepala_gizi_dapat_mengubah_persentase_selama_total_100(): void
    {
        $this->actingAs($this->akunKepalaGizi())
            ->put(route('kepalagizi.pembagian-makan.update'), [
                'rows' => $this->barisForm(['selingan-siang' => 10, 'selingan-sore' => 15]),
            ])
            ->assertRedirect(route('kepalagizi.pembagian-makan.index'))
            ->assertSessionHasNoErrors();

        $this->assertEquals(10, (float) PembagianMakan::where('waktu_makan', 'selingan-siang')->value('persentase'));
        $this->assertEquals(15, (float) PembagianMakan::where('waktu_makan', 'selingan-sore')->value('persentase'));
    }

    public function test_waktu_makan_yang_masih_dipakai_menu_tidak_dapat_dihapus(): void
    {
        $this->buatMenu('pagi');
        $pagi = PembagianMakan::where('waktu_makan', 'pagi')->first();

        $this->actingAs($this->akunKepalaGizi())
            ->put(route('kepalagizi.pembagian-makan.update'), [
                'rows' => $this->barisForm(), 'deleted' => [$pagi->getKey()],
            ])
            ->assertSessionHasErrors('rows');

        $this->assertDatabaseHas('waktu_makan', ['waktu_makan' => $pagi->getKey()]);
    }
}
