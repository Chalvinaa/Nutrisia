<?php

namespace Tests\Feature;

use App\Models\Konsultasi;
use App\Models\Pasien;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\BuatDataUji;
use Tests\TestCase;

class NoErmPasienTest extends TestCase
{
    use RefreshDatabase, BuatDataUji;

    private function data(array $o = []): array
    {
        return array_merge([
            'nama' => 'Siti Aminah', 'no_erm' => '00012345', 'nik' => '1371010101800001',
            'jenis_kelamin' => 'P', 'tanggal_lahir' => '1980-01-01', 'berat_badan' => 62, 'tinggi_badan' => 158, 'aktivitas' => 'ringan',
        ], $o);
    }

    public function test_no_erm_adalah_kunci_utama_pasien_dan_nik_tetap_unik(): void
    {
        $this->assertSame('no_erm', (new Pasien)->getKeyName());
        $this->actingAs($this->akunPetugasGizi())->post(route('petugasgizi.pasien.store'), $this->data())->assertRedirect(route('petugasgizi.pasien.index'));

        $p = Pasien::find('00012345');                       // dicari lewat No. RME
        $this->assertNotNull($p);
        $this->assertSame('1371010101800001', $p->nik);      // NIK tetap tersimpan sebagai kolom biasa

        $this->actingAs($this->akunPetugasGizi())                // NIK yang sama tidak boleh dipakai pasien lain
            ->post(route('petugasgizi.pasien.store'), $this->data(['no_erm' => '00012346']))->assertSessionHasErrors('nik');
        $this->assertSame(1, Pasien::count());
    }

    public function test_no_erm_wajib_unik_dan_tepat_8_digit_angka(): void
    {
        $petugas = $this->akunPetugasGizi();
        $this->buatPasien(['no_erm' => '00000099']);
        foreach (['', 'ABC123', '12 34', '12-34', '5', '1234567', '123456789', '00000099'] as $nilai) {   // kosong, huruf, spasi, tanda hubung, kurang dari 8, lebih dari 8, kembar
            $this->actingAs($petugas)->post(route('petugasgizi.pasien.store'), $this->data(['no_erm' => $nilai]))->assertSessionHasErrors('no_erm');
        }
    }

    public function test_nol_di_depan_dipertahankan_apa_adanya_dan_nomor_kurang_dari_8_digit_tidak_bisa_disimpan(): void
    {
        $petugas = $this->akunPetugasGizi();
        $this->actingAs($petugas)->post(route('petugasgizi.pasien.store'), $this->data(['no_erm' => '00084731', 'nik' => '1371010101800021']))->assertRedirect();

        $this->assertNotNull(Pasien::find('00084731'));                      // tidak menjadi 84731
        $this->assertSame('00084731', Pasien::where('nik', '1371010101800021')->value('no_erm'));

        // nomor yang kurang dari 8 digit tidak ditambah nol, tetapi ditolak
        foreach (['84731', '5', '1234567'] as $pendek) {
            $this->actingAs($petugas)->post(route('petugasgizi.pasien.store'), $this->data(['no_erm' => $pendek, 'nik' => '1371010101800022']))->assertSessionHasErrors('no_erm');
        }
        $this->assertSame(1, Pasien::count());
    }

    public function test_mengubah_no_erm_ikut_memperbarui_riwayat_konsultasi(): void
    {
        $petugas = $this->akunPetugasGizi();
        $pasien = $this->buatPasien(['no_erm' => 'T0000001']);
        Konsultasi::create([
            'no_erm' => $pasien->getKey(), 'nip' => $petugas->getKey(), 'snap_tanggal_lahir' => '1980-01-01', 'gdp' => 150, 'bmi' => 22, 'status_gizi' => 'Normal',
            'kebutuhan_kalori' => 1750, 'keb_karbohidrat' => 262, 'keb_protein' => 65, 'keb_lemak' => 48, 'keb_natrium' => 1500, 'keb_serat' => 30,
        ]);

        $this->actingAs($petugas)->get(route('petugasgizi.pasien.edit', 'T0000001'))->assertOk()->assertSee('No. RME belum diisi');
        $this->actingAs($petugas)->put(route('petugasgizi.pasien.update', 'T0000001'), $this->data(['no_erm' => '00998888', 'nik' => $pasien->nik]))->assertRedirect();

        $this->assertSame(1, Konsultasi::where('no_erm', '00998888')->count());      // riwayat ikut pindah (ON UPDATE CASCADE)
        $this->assertSame(0, Konsultasi::where('no_erm', 'T0000001')->count());
    }

    public function test_import_mewajibkan_kolom_no_erm_dan_menolak_nik_milik_pasien_lain(): void
    {
        $petugas = $this->akunPetugasGizi();
        $this->buatPasien(['no_erm' => '00000001', 'nik' => '1371010101800009']);

        $csv = "nama,no rme,nik,jenis kelamin,tanggal lahir,berat badan,tinggi badan\n"
             . "Baru Satu,00000011,1371010101800011,P,1980-01-01,60,160\n"
             . "Bentrok Nik,00000012,1371010101800009,P,1980-01-01,60,160\n"
             . "Tanpa Erm,,1371010101800012,P,1980-01-01,60,160\n";
        $berkas = UploadedFile::fake()->createWithContent('pasien.csv', $csv);
        $this->actingAs($petugas)->post(route('petugasgizi.pasien.import'), ['file' => $berkas])->assertRedirect();

        $this->assertNotNull(Pasien::find('00000011'));                 // baris valid tersimpan
        $this->assertNull(Pasien::find('00000012'));                    // NIK sudah milik 00000001 -> dilewati
        $this->assertSame(2, Pasien::count());                        // baris tanpa No. RME juga dilewati

        $tanpaKolom = UploadedFile::fake()->createWithContent('pasien2.csv', "nama,nik,jenis kelamin,tanggal lahir,berat badan,tinggi badan\nX,1371010101800020,P,1980-01-01,60,160\n");
        $this->actingAs($petugas)->post(route('petugasgizi.pasien.import'), ['file' => $tanpaKolom])->assertSessionHasErrors('file');
    }

    public function test_konsultasi_tidak_lagi_memiliki_kolom_nik(): void
    {
        $this->assertTrue(Schema::hasColumn('konsultasi', 'no_erm'));
        $this->assertFalse(Schema::hasColumn('konsultasi', 'nik'));
    }
}
