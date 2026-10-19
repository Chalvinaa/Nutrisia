<?php

namespace Tests\Feature;

use App\Models\Konsultasi;
use App\Models\Menu;
use App\Models\Moora;
use App\Services\MooraService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuatDataUji;
use Tests\TestCase;

class RiwayatDetailTersimpanTest extends TestCase
{
    use RefreshDatabase, BuatDataUji;

    private $penyakit;

    private function konsultasiTersimpan(): Konsultasi
    {
        $this->penyakit = $this->buatPenyakit('Hipertensi');
        $this->buatMenuSemuaWaktu();
        // beberapa menu tambahan agar ada kandidat yang tidak masuk tujuh teratas
        foreach (['pagi', 'siang', 'malam'] as $w) {
            for ($i = 0; $i < 8; $i++) {
                $this->buatMenu($w, ['kalori' => 290 + $i * 5, 'protein' => 8 + $i, 'natrium' => 400 - $i * 20]);
            }
        }
        $pasien = $this->buatPasien();
        $this->actingAs($this->akunPetugasGizi())->post(route('petugasgizi.konsultasi.proses'), [
            'pasien_id' => $pasien->getKey(), 'berat_badan' => 62, 'tinggi_badan' => 165, 'aktivitas' => 'ringan',
            'penyakit_id' => $this->penyakit->getKey(), 'gdp' => 150,
        ])->assertRedirect();
        $this->post(route('petugasgizi.konsultasi.store'), ['pasien_id' => $pasien->getKey()])->assertRedirect();

        return Konsultasi::where('no_erm', $pasien->getKey())->firstOrFail();
    }

    /** Ringkasan tanpa objek model agar mudah dibandingkan. */
    private function ringkas(array $detail): array
    {
        $out = [];
        foreach ($detail as $w => $d) {
            $out[$w] = [
                'kriteria' => array_map(fn ($c) => [$c['kode'], round($c['bobot'], 4), $c['jenis']], $d['kriteria']),
                'baris' => array_map(fn ($b) => [$b['menu']->id_menu, $b['ranking'], round($b['yi'], 4), array_map(fn ($s) => [$s['nilai'], $s['norm'], $s['terbobot']], $b['sel'])], $d['baris']),
            ];
        }
        return $out;
    }

    public function test_bobot_dan_jenis_tersimpan_saat_konsultasi_disimpan(): void
    {
        $k = $this->konsultasiTersimpan();
        $rows = Moora::where('id_konsultasi', $k->getKey())->get();
        $this->assertGreaterThan(0, $rows->count());

        foreach ($this->penyakit->kriteria as $kr) {
            $contoh = $rows->firstWhere('id_kriteria', $kr->getKey());
            $this->assertEqualsWithDelta((float) $kr->pivot->bobot, (float) $contoh->snap_bobot, 0.00001);
            $this->assertSame($kr->pivot->tipe, $contoh->snap_tipe);
        }
        $this->assertSame(0, $rows->whereNull('snap_bobot')->count());
    }

    public function test_detail_riwayat_tidak_berubah_walau_bobot_jenis_dan_menu_diubah_kemudian(): void
    {
        $k = $this->konsultasiTersimpan();
        $service = app(MooraService::class);
        $asli = $this->ringkas($service->detailTersimpan($k));

        // Perubahan di kemudian hari: bobot dan jenis semua kriteria, serta nilai gizi semua menu
        DB::table('bobot')->where('id_penyakit', $this->penyakit->getKey())->update(['bobot' => 0.10, 'tipe' => 'benefit']);
        Menu::query()->update(['kalori' => DB::raw('kalori + 50'), 'protein' => DB::raw('protein + 5')]);

        $this->assertSame($asli, $this->ringkas($service->detailTersimpan($k->fresh())), 'detail tersimpan harus sama persis');

        // Penghitungan ulang dengan pengaturan sekarang memang berbeda (inilah yang dulu terjadi pada halaman riwayat)
        $live = $this->ringkas($service->detailPerWaktu($this->penyakit->fresh(), (float) $k->kebutuhan_kalori));
        $this->assertNotSame($asli, $live);

        // Halaman riwayat memakai data tersimpan
        $resp = $this->get(route('petugasgizi.riwayat.detail', $k->getKey()))->assertOk();
        $this->assertSame($asli, $this->ringkas($resp->viewData('detailMoora')));
    }

    public function test_urutan_dan_peringkat_tujuh_teratas_sama_dengan_hasil_rekomendasi_tersimpan(): void
    {
        $k = $this->konsultasiTersimpan();
        $detail = app(MooraService::class)->detailTersimpan($k);

        foreach ($k->hasilMenu->groupBy('waktu_makan') as $waktu => $hasil) {
            $urut = collect($detail[$waktu]['baris'])->take($hasil->count())->pluck('menu.id_menu')->all();
            $this->assertSame($hasil->sortBy('ranking')->pluck('id_menu')->all(), $urut, "urutan {$waktu}");
        }
    }

    public function test_konsultasi_lama_tanpa_data_tersimpan_tetap_bisa_dibuka(): void
    {
        $k = $this->konsultasiTersimpan();
        Moora::where('id_konsultasi', $k->getKey())->delete();

        $this->assertSame([], app(MooraService::class)->detailTersimpan($k));
        $this->get(route('petugasgizi.riwayat.detail', $k->getKey()))->assertOk();   // cadangan: dihitung ulang
    }

    public function test_menu_yang_hanya_ada_pada_detail_perhitungan_tidak_dapat_dihapus(): void
    {
        $k = $this->konsultasiTersimpan();
        $hasilIds = $k->hasilMenu->pluck('id_menu')->all();
        $kandidat = Moora::where('id_konsultasi', $k->getKey())->pluck('id_menu')->unique()->diff($hasilIds)->first();
        $this->assertNotNull($kandidat, 'harus ada kandidat di luar tujuh teratas');
        $menu = Menu::findOrFail($kandidat);

        $this->actingAs($this->akunKepalaGizi())
            ->delete(route('kepalagizi.menu.destroy', [$menu->waktu_makan, $menu]))
            ->assertSessionHasErrors('menu');
        $this->assertDatabaseHas('menu', ['id_menu' => $kandidat]);
        // pesannya menjelaskan bahwa menu ikut dihitung (bukan "masuk rekomendasi")
        $this->assertStringContainsString('ikut dihitung sebagai alternatif MOORA', session('errors')->first('menu'));
        $this->assertStringNotContainsString('masuk rekomendasi', session('errors')->first('menu'));
    }

    public function test_menu_yang_belum_pernah_dipakai_pada_konsultasi_mana_pun_tetap_dapat_dihapus(): void
    {
        $this->konsultasiTersimpan();
        $baru = $this->buatMenu('pagi');   // dibuat sesudah konsultasi, tidak pernah ikut dihitung

        $this->actingAs($this->akunKepalaGizi())
            ->delete(route('kepalagizi.menu.destroy', [$baru->waktu_makan, $baru]))
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseMissing('menu', ['id_menu' => $baru->getKey()]);
    }
}
