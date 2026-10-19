<?php

namespace Tests\Feature;

use App\Models\Pasien;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuatDataUji;
use Tests\TestCase;

/** Tipe dan panjang kolom disesuaikan dengan isi datanya (bukan VARCHAR(255) semua). */
class UkuranKolomTest extends TestCase
{
    use RefreshDatabase, BuatDataUji;

    private function tipe(string $tabel, string $kolom): string
    {
        return strtolower((string) DB::table('information_schema.columns')->whereRaw('table_schema = DATABASE()')
            ->where('table_name', $tabel)->where('column_name', $kolom)->value('column_type'));
    }

    public function test_ukuran_kolom_sesuai_isi_data(): void
    {
        $diharapkan = [
            ['pasien', 'nik', 'char(16)'], ['pasien', 'no_erm', 'varchar(8)'], ['pasien', 'nama', 'varchar(100)'], ['pasien', 'alamat', 'varchar(150)'],
            ['pasien', 'kelurahan', 'varchar(50)'], ['pasien', 'rt', 'varchar(3)'],
            ['user', 'nip', 'varchar(18)'], ['user', 'name', 'varchar(100)'], ['user', 'username', 'varchar(50)'], ['user', 'email', 'varchar(100)'],
            ['menu', 'id_menu', 'varchar(10)'], ['menu', 'nama', 'varchar(150)'], ['kriteria', 'id_kriteria', 'varchar(20)'], ['kriteria', 'nama', 'varchar(30)'],
            ['penyakit_penyerta', 'id_penyakit', 'varchar(60)'], ['penyakit_penyerta', 'nama', 'varchar(60)'],
            ['waktu_makan', 'waktu_makan', 'varchar(30)'], ['waktu_makan', 'label', 'varchar(30)'],
            ['konsultasi', 'id_konsultasi', 'varchar(20)'], ['konsultasi', 'status_gizi', 'varchar(30)'],
        ];
        foreach ($diharapkan as [$tabel, $kolom, $tipe]) {
            $this->assertSame($tipe, $this->tipe($tabel, $kolom), "{$tabel}.{$kolom}");
        }
        $this->assertStringStartsWith('enum(', $this->tipe('konsultasi', 'snap_aktivitas'));
    }

    public function test_tipe_kunci_tamu_selalu_sama_dengan_kunci_yang_diacu(): void
    {
        $beda = DB::select(
            'SELECT k.table_name AS tabel, k.column_name AS kolom, c1.column_type AS tipe, c2.column_type AS tipe_acuan '
            .'FROM information_schema.key_column_usage k '
            .'JOIN information_schema.columns c1 ON c1.table_schema = k.table_schema AND c1.table_name = k.table_name AND c1.column_name = k.column_name '
            .'JOIN information_schema.columns c2 ON c2.table_schema = k.referenced_table_schema AND c2.table_name = k.referenced_table_name AND c2.column_name = k.referenced_column_name '
            .'WHERE k.table_schema = DATABASE() AND k.referenced_table_name IS NOT NULL AND (c1.column_type <> c2.column_type OR c1.collation_name <> c2.collation_name)'
        );
        $this->assertSame([], $beda);
    }

    public function test_isian_yang_melebihi_ukuran_kolom_ditolak_dengan_pesan_validasi(): void
    {
        $petugas = $this->akunPetugasGizi();
        $dasar = ['no_erm' => '00000077', 'nik' => '1371010101800077', 'nama' => 'Uji', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '1980-01-01',
                  'berat_badan' => 60, 'tinggi_badan' => 160, 'aktivitas' => 'ringan'];

        foreach ([['nama', 101], ['alamat', 151], ['kelurahan', 51], ['kecamatan', 51], ['no_erm', 9]] as [$kolom, $panjang]) {
            $this->actingAs($petugas)->post(route('petugasgizi.pasien.store'), array_merge($dasar, [$kolom => str_repeat('a', $panjang)]))->assertSessionHasErrors($kolom);
        }
        $this->assertSame(0, Pasien::count());

        $kepala = $this->akunKepalaGizi();
        $this->actingAs($kepala)->post(route('kepalagizi.users.store'), [
            'nama' => str_repeat('a', 101), 'nip' => '199707072022012005', 'username' => 'u1', 'email' => str_repeat('a', 96).'@x.id',
            'role' => 'Petugas Gizi', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors(['nama', 'email']);
    }

    public function test_import_menolak_baris_yang_alamatnya_terlalu_panjang_bukan_memotongnya(): void
    {
        $csv = "nama,no rme,nik,jenis kelamin,tanggal lahir,berat badan,tinggi badan,alamat\n"
             . "Pendek,00000001,1371010101800011,P,1980-01-01,60,160,Jl. Pendek\n"
             . "Panjang,00000002,1371010101800012,P,1980-01-01,60,160,".str_repeat('x', 151)."\n";
        $this->actingAs($this->akunPetugasGizi())->post(route('petugasgizi.pasien.import'), ['file' => UploadedFile::fake()->createWithContent('p.csv', $csv)])->assertRedirect();

        $this->assertNotNull(Pasien::find('00000001'));
        $this->assertNull(Pasien::find('00000002'));
    }

    public function test_judul_kolom_lama_no_erm_tetap_dikenali_pada_import(): void
    {
        $csv = "nama,no erm,nik,jenis kelamin,tanggal lahir,berat badan,tinggi badan\nLama,00000009,1371010101800019,P,1980-01-01,60,160\n";
        $this->actingAs($this->akunPetugasGizi())->post(route('petugasgizi.pasien.import'), ['file' => UploadedFile::fake()->createWithContent('p.csv', $csv)])->assertRedirect();
        $this->assertNotNull(Pasien::find('00000009'));
    }

    public function test_label_nomor_rekam_medis_di_antarmuka_adalah_no_rme(): void
    {
        $this->buatPasien(['no_erm' => '00000055']);
        $petugas = $this->akunPetugasGizi();
        $this->actingAs($petugas)->get(route('petugasgizi.pasien.create'))->assertOk()->assertSee('No. RME (Nomor Rekam Medis Elektronik)')->assertDontSee('No. ERM');
        $this->actingAs($petugas)->get(route('petugasgizi.pasien.index'))->assertOk()->assertSee('No. RME')->assertDontSee('No. ERM');
        $this->actingAs($petugas)->get(route('petugasgizi.pasien.show', '00000055'))->assertOk()->assertSee('No. RME')->assertDontSee('No. ERM');
    }
}
