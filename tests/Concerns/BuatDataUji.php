<?php

namespace Tests\Concerns;

use App\Models\{Kriteria, Menu, Pasien, Penyakit, User};

/**
 * Pembantu pembuatan data uji (akun per peran, kriteria, penyakit + bobot,
 * menu, dan pasien) agar tiap kasus uji singkat dan mudah dibaca.
 */
trait BuatDataUji
{
    protected function buatAkun(string $role = 'petugas_gizi', array $override = []): User
    {
        static $n = 0;
        $n++;

        return User::create(array_merge([
            'nip'       => sprintf('19900101%010d', $n),   // NIP 18 digit (kunci akun)
            'name'      => "Pengguna Uji {$n}",
            'username'  => "uji{$n}",
            'email'     => "uji{$n}@nutrisia.test",
            'password'  => 'rahasia123',   // otomatis di-hash oleh cast "hashed"
            'role'      => $role,
            'is_active' => true,
        ], $override));
    }

    protected function akunKepalaGizi(array $o = []): User  { return $this->buatAkun('kepala_gizi', $o); }
    protected function akunPetugasGizi(array $o = []): User  { return $this->buatAkun('petugas_gizi', $o); }
    protected function akunKeduanya(array $o = []): User  { return $this->buatAkun('keduanya', $o); }

    /** Enam kriteria MOORA sistem: kalori, karbohidrat, protein, lemak, natrium, serat. */
    protected function buatKriteria(): array
    {
        $daftar = [
            ['Kalori', 'kalori'], ['Karbohidrat', 'karbohidrat'], ['Protein', 'protein'],
            ['Lemak', 'lemak'], ['Natrium', 'natrium'], ['Serat', 'serat'],
        ];
        $hasil = [];
        foreach ($daftar as [$nama, $kode]) {
            $hasil[$kode] = Kriteria::firstOrCreate(['id_kriteria' => $kode], ['nama' => $nama, 'tipe' => 'cost']);
        }
        return $hasil;
    }

    /** Penyakit beserta bobot 6 kriteria (total 1,00). Serat = benefit, lainnya cost. */
    protected function buatPenyakit(string $nama = 'Diabetes Melitus Tipe 2'): Penyakit
    {
        $penyakit = Penyakit::create(['nama' => $nama, 'aktif' => true]);
        $bobot = ['kalori' => 0.20, 'karbohidrat' => 0.20, 'protein' => 0.15,
                  'lemak' => 0.15, 'natrium' => 0.15, 'serat' => 0.15];

        $set = [];
        foreach ($this->buatKriteria() as $kode => $k) {
            $set[$k->getKey()] = [
                'bobot' => $bobot[$kode],
                'tipe'  => $kode === 'serat' ? 'benefit' : 'cost',
            ];
        }
        $penyakit->setBobot($set);
        return $penyakit->fresh();
    }

    protected function buatMenu(string $waktu = 'pagi', array $override = []): Menu
    {
        static $n = 0;
        $n++;

        return Menu::create(array_merge([
            'nama' => "Menu Uji {$n}", 'waktu_makan' => $waktu,
            'kalori' => 300, 'karbohidrat' => 40, 'protein' => 10,
            'lemak' => 8, 'natrium' => 300, 'serat' => 4,
            'aktif' => true,
        ], $override));
    }

    /** Dua menu untuk tiap waktu makan bawaan sistem (5 waktu makan). */
    protected function buatMenuSemuaWaktu(): void
    {
        foreach (array_keys(Menu::WAKTU) as $waktu) {
            $this->buatMenu($waktu, ['kalori' => 300]);
            $this->buatMenu($waktu, ['kalori' => 350, 'protein' => 14]);
        }
    }

    protected function buatPasien(array $override = []): Pasien
    {
        static $n = 0;
        $n++;

        // Isian lama bernama penyakit_id; kolom sekarang id_penyakit (nilainya kode penyakit)
        // Isian lama bernama umur: diubah menjadi tanggal lahir (umur tidak lagi disimpan)
        if (array_key_exists('umur', $override)) {
            $override['tanggal_lahir'] = \Carbon\Carbon::today()->subYears((int) $override['umur'])->subDays(10)->toDateString();
            unset($override['umur']);
        }

        if (array_key_exists('penyakit_id', $override)) {
            $override['id_penyakit'] = $override['penyakit_id'];
            unset($override['penyakit_id']);
        }

        return Pasien::create(array_merge([
            'no_erm' => sprintf('%08d', $n),
            'nama' => "Pasien Uji {$n}",
            'nik' => str_pad((string) (3201010000000000 + $n), 16, '0', STR_PAD_LEFT),
            'jenis_kelamin' => 'P', 'tanggal_lahir' => '1975-05-10',
            'berat_badan' => 65, 'tinggi_badan' => 160, 'aktivitas' => 'ringan',
            'id_penyakit' => null,
        ], $override));
    }
}
