<?php

namespace Tests\Feature\KepalaGizi;

use App\Models\Penyakit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\BuatDataUji;
use Tests\TestCase;

class DeskripsiPenyakitTest extends TestCase
{
    use RefreshDatabase, BuatDataUji;

    public function test_penyakit_hanya_punya_satu_kolom_deskripsi(): void
    {
        $this->assertTrue(Schema::hasColumn('penyakit_penyerta', 'deskripsi'));
        $this->assertFalse(Schema::hasColumn('penyakit_penyerta', 'deskripsi_singkat'));
    }

    public function test_deskripsi_tersimpan_utuh_dan_daftar_menampilkan_versi_terpotong(): void
    {
        $panjang = 'Batasi asupan natrium maksimal 1500 mg per hari, hindari makanan olahan dan asin, perbanyak sayur serta buah segar setiap hari.';

        $this->actingAs($this->akunKepalaGizi())
            ->post(route('kepalagizi.penyakit.store'), ['nama' => 'Penyakit Uji', 'deskripsi' => $panjang])
            ->assertRedirect();

        $p = Penyakit::where('nama', 'Penyakit Uji')->firstOrFail();
        $this->assertSame($panjang, $p->deskripsi);                                   // tersimpan utuh

        $this->actingAs($this->akunKepalaGizi())->get(route('kepalagizi.penyakit.index'))
            ->assertOk()->assertSee('Batasi asupan natrium maksimal 1500 mg per hari', false)
            ->assertDontSee($panjang, false);                                          // daftar hanya menampilkan potongan
        $this->actingAs($this->akunKepalaGizi())->get(route('kepalagizi.penyakit.show', $p))
            ->assertOk()->assertSee($panjang, false);                                  // halaman detail menampilkan lengkap
    }
}
