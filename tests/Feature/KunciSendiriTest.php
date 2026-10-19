<?php

namespace Tests\Feature;

use App\Models\Konsultasi;
use App\Models\KonsultasiMenu;
use App\Models\Moora;
use App\Models\Penyakit;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\BuatDataUji;
use Tests\TestCase;

/** Tiga tabel penghubung kini memiliki kunci utama sendiri (kode buatan), dengan pasangan kolom lama tetap unik. */
class KunciSendiriTest extends TestCase
{
    use RefreshDatabase, BuatDataUji;

    public function test_kunci_utama_tiga_tabel_penghubung_adalah_satu_kolom_kode_buatan(): void
    {
        foreach (['bobot' => 'id_bobot', 'konsultasi_menu' => 'id_konsultasi_menu', 'perhitungan_moora' => 'id_perhitungan_moora'] as $tabel => $pk) {
            $kunci = collect(DB::select("SHOW KEYS FROM `{$tabel}` WHERE Key_name = 'PRIMARY'"))->pluck('Column_name')->all();
            $this->assertSame([$pk], $kunci, "kunci utama {$tabel}");
        }
    }

    public function test_bobot_dibuat_dengan_kode_dan_pasangan_penyakit_kriteria_tetap_unik(): void
    {
        $p = $this->buatPenyakit('Penyakit Uji');
        $kode = DB::table('bobot')->where('id_penyakit', $p->getKey())->orderBy('id_bobot')->pluck('id_bobot')->all();
        $this->assertCount(6, $kode);
        foreach ($kode as $k) { $this->assertMatchesRegularExpression('/^BB-\d{4}$/', $k); }

        $this->expectException(QueryException::class);   // pasangan penyakit + kriteria yang sama ditolak
        DB::table('bobot')->insert(['id_bobot' => 'BB-9999', 'id_penyakit' => $p->getKey(), 'id_kriteria' => 'kalori', 'bobot' => 0.1, 'tipe' => 'cost', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_setbobot_memperbarui_menambah_dan_menghapus_tanpa_mengganti_kode_lama(): void
    {
        $p = $this->buatPenyakit('Penyakit Uji');
        $asal = DB::table('bobot')->where('id_penyakit', $p->getKey())->pluck('id_bobot', 'id_kriteria')->all();

        $p->setBobot([
            'kalori' => ['bobot' => 0.30, 'tipe' => 'cost'],
            'protein' => ['bobot' => 0.70, 'tipe' => 'benefit'],
        ]);

        $sesudah = DB::table('bobot')->where('id_penyakit', $p->getKey())->get()->keyBy('id_kriteria');
        $this->assertCount(2, $sesudah);                                           // empat kriteria lain dihapus
        $this->assertSame($asal['kalori'], $sesudah['kalori']->id_bobot);        // kode lama dipertahankan
        $this->assertEquals(0.30, (float) $sesudah['kalori']->bobot);
        $this->assertSame('benefit', $sesudah['protein']->tipe);

        $p->setBobot(['kalori' => ['bobot' => 0.5, 'tipe' => 'cost'], 'serat' => ['bobot' => 0.5, 'tipe' => 'benefit']]);
        $baru = DB::table('bobot')->where('id_penyakit', $p->getKey())->where('id_kriteria', 'serat')->value('id_bobot');
        $this->assertMatchesRegularExpression('/^BB-\d{4}$/', $baru);
    }

    public function test_hasil_konsultasi_dan_detail_perhitungan_memiliki_kode_sendiri(): void
    {
        $this->buatPenyakit('Hipertensi');
        $this->buatMenuSemuaWaktu();
        $pasien = $this->buatPasien();
        $this->actingAs($this->akunPetugasGizi())->post(route('petugasgizi.konsultasi.proses'), [
            'pasien_id' => $pasien->getKey(), 'berat_badan' => 62, 'tinggi_badan' => 165, 'aktivitas' => 'ringan',
            'penyakit_id' => Penyakit::first()->getKey(), 'gdp' => 150,
        ])->assertRedirect();
        $this->post(route('petugasgizi.konsultasi.store'), ['pasien_id' => $pasien->getKey()])->assertRedirect();

        $k = Konsultasi::firstOrFail();
        $km = KonsultasiMenu::where('id_konsultasi', $k->getKey())->pluck('id_konsultasi_menu');
        $pm = Moora::where('id_konsultasi', $k->getKey())->pluck('id_perhitungan_moora');
        $this->assertGreaterThan(0, $km->count());
        $this->assertGreaterThan(0, $pm->count());
        $this->assertSame($km->count(), $km->unique()->count());
        $this->assertSame($pm->count(), $pm->unique()->count());
        $this->assertMatchesRegularExpression('/^KM-\d{6}$/', $km->first());
        $this->assertMatchesRegularExpression('/^PM-\d{6}$/', $pm->first());
    }

    public function test_tidak_ada_kolom_id_angka_atau_auto_increment_pada_tabel_inti(): void
    {
        foreach (['bobot', 'konsultasi_menu', 'perhitungan_moora', 'pasien', 'user', 'menu', 'kriteria', 'penyakit_penyerta', 'konsultasi', 'waktu_makan'] as $tabel) {
            $this->assertFalse(Schema::hasColumn($tabel, 'id'), "{$tabel} tidak boleh punya kolom id");
        }
    }
}
