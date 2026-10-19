<?php

namespace Tests\Feature;

use App\Models\PembagianMakan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatDataUji;
use Tests\TestCase;

/** Tulisan "Sarapan" diganti "Makan Pagi" pada seluruh tampilan sistem. */
class LabelMakanPagiTest extends TestCase
{
    use RefreshDatabase, BuatDataUji;

    public function test_label_waktu_makan_pagi_adalah_makan_pagi(): void
    {
        $this->assertSame('Makan Pagi', PembagianMakan::where('waktu_makan', 'pagi')->value('label'));
        $this->assertSame('Makan Pagi', \App\Models\Menu::waktuLabel('pagi'));
    }

    public function test_tab_dan_tombol_pada_halaman_menu_tidak_lagi_menyebut_sarapan(): void
    {
        $this->buatMenuSemuaWaktu();
        $this->actingAs($this->akunKepalaGizi())->get(route('kepalagizi.menu.index', 'pagi'))
            ->assertOk()->assertSee('Makan Pagi')->assertDontSee('Sarapan')->assertDontSee('sarapan');
        $this->actingAs($this->akunPetugasGizi())->get(route('petugasgizi.menu.index', 'pagi'))
            ->assertOk()->assertSee('Makan Pagi')->assertDontSee('Sarapan');
    }

    public function test_nama_berkas_unduhan_excel_memakai_makan_pagi(): void
    {
        $resp = $this->actingAs($this->akunKepalaGizi())->get(route('kepalagizi.menu.export', 'pagi'))->assertOk();
        $this->assertStringContainsString('Menu-makan-pagi-', $resp->headers->get('Content-Disposition'));
    }
}
