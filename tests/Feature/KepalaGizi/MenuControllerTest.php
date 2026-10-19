<?php

namespace Tests\Feature\KepalaGizi;

use App\Models\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatDataUji;
use Tests\TestCase;

class MenuControllerTest extends TestCase
{
    use RefreshDatabase, BuatDataUji;

    private function dataMenu(array $override = []): array
    {
        return array_merge([
            'nama' => 'Bubur Ayam Sehat', 'kalori' => 300, 'karbohidrat' => 40,
            'protein' => 12, 'lemak' => 8, 'natrium' => 300, 'serat' => 4,
        ], $override);
    }

    public function test_kepala_gizi_dapat_membuka_daftar_menu_per_waktu_makan(): void
    {
        $this->buatMenu('pagi', ['nama' => 'Nasi Merah Telur']);

        $this->actingAs($this->akunKepalaGizi())
            ->get(route('kepalagizi.menu.index', 'pagi'))
            ->assertOk()
            ->assertSee('Nasi Merah Telur');
    }

    public function test_waktu_makan_yang_tidak_dikenal_menghasilkan_404(): void
    {
        $this->actingAs($this->akunKepalaGizi())
            ->get(route('kepalagizi.menu.index', 'tidak-ada'))
            ->assertNotFound();
    }

    public function test_kepala_gizi_dapat_menambah_menu_dan_kode_dibuat_otomatis(): void
    {
        $this->actingAs($this->akunKepalaGizi())
            ->post(route('kepalagizi.menu.store', 'pagi'), $this->dataMenu())
            ->assertRedirect(route('kepalagizi.menu.index', 'pagi'));

        $this->assertDatabaseHas('menu', ['nama' => 'Bubur Ayam Sehat', 'waktu_makan' => 'pagi', 'id_menu' => 'MP1']);
    }

    public function test_nilai_gizi_nol_atau_kosong_ditolak(): void
    {
        $this->actingAs($this->akunKepalaGizi())
            ->post(route('kepalagizi.menu.store', 'pagi'), $this->dataMenu(['kalori' => 0, 'serat' => '']))
            ->assertSessionHasErrors(['kalori', 'serat']);

        $this->assertDatabaseCount('menu', 0);
    }

    public function test_menu_dengan_natrium_dan_lemak_tinggi_tetap_dapat_disimpan(): void
    {
        // Tidak ada batas gizi per menu: semua menu dapat dimasukkan
        $this->actingAs($this->akunKepalaGizi())
            ->post(route('kepalagizi.menu.store', 'pagi'), $this->dataMenu(['natrium' => 900, 'lemak' => 20]))
            ->assertRedirect(route('kepalagizi.menu.index', 'pagi'));

        $this->assertDatabaseHas('menu', ['nama' => 'Bubur Ayam Sehat', 'natrium' => 900, 'lemak' => 20]);
    }

    public function test_menu_yang_belum_dipakai_dapat_dihapus(): void
    {
        $menu = $this->buatMenu('pagi');

        $this->actingAs($this->akunKepalaGizi())
            ->delete(route('kepalagizi.menu.destroy', ['pagi', $menu]))
            ->assertRedirect();

        $this->assertDatabaseMissing('menu', ['id_menu' => $menu->getKey()]);
    }

    public function test_petugas_gizi_tidak_dapat_mengelola_menu(): void
    {
        $this->actingAs($this->akunPetugasGizi())
            ->post(route('kepalagizi.menu.store', 'pagi'), $this->dataMenu())
            ->assertRedirect('/petugas-gizi/dashboard');

        $this->assertSame(0, Menu::count());
    }
}
