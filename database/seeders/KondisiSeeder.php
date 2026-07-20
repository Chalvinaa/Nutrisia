<?php
namespace Database\Seeders;

use App\Models\Kondisi;
use App\Models\Kriteria;
use App\Models\User;
use Illuminate\Database\Seeder;

class KondisiSeeder extends Seeder
{
    public function run(): void
    {
        $admin    = User::where('role', 'admin')->first();
        $adminId  = $admin?->id;

        // Urutan bobot: kalori, karbohidrat, protein, lemak, natrium, serat, gula
        // Semua baris dijumlah = 1.0000
        $kode     = ['kalori', 'karbohidrat', 'protein', 'lemak', 'natrium', 'serat', 'gula'];
        $kriteria = Kriteria::whereIn('kode', $kode)->get()->keyBy('kode');

        $daftar = [
            // [nama, deskripsi_singkat, [bobot per kriteria sesuai urutan $kode]]
            [
                'DM Tipe 2 (Tanpa Penyakit Penyerta)',
                'Diet DM standar tanpa penyesuaian khusus penyerta.',
                [0.15, 0.20, 0.15, 0.15, 0.10, 0.10, 0.15],
            ],
            [
                'DM + Hipertensi',
                'Batasi natrium ketat, kurangi karbohidrat dan gula.',
                [0.12, 0.15, 0.13, 0.12, 0.20, 0.10, 0.18],
            ],
            [
                'DM + Penyakit Kardiovaskular',
                'Rendah lemak jenuh & natrium, kontrol gula.',
                [0.14, 0.14, 0.13, 0.20, 0.15, 0.10, 0.14],
            ],
            [
                'DM + Nefropati',
                'Batasi protein & natrium sesuai tahap gagal ginjal.',
                [0.13, 0.14, 0.20, 0.13, 0.18, 0.08, 0.14],
            ],
            [
                'DM + Neuropati',
                'Kontrol gula ketat, cukup protein untuk saraf.',
                [0.13, 0.18, 0.15, 0.13, 0.12, 0.12, 0.17],
            ],
            [
                'DM + Retinopati',
                'Kendalikan glukosa & tekanan darah secara ketat.',
                [0.13, 0.17, 0.14, 0.13, 0.15, 0.10, 0.18],
            ],
            [
                'DM + Infeksi Kulit/Oral',
                'Tinggi protein untuk penyembuhan luka dan imunitas.',
                [0.12, 0.13, 0.25, 0.12, 0.12, 0.10, 0.16],
            ],
            [
                'DM + Obesitas',
                'Rendah kalori & karbohidrat, tinggi serat, kontrol gula.',
                [0.20, 0.20, 0.12, 0.13, 0.08, 0.15, 0.12],
            ],
        ];

        foreach ($daftar as [$nama, $desc, $bobotArr]) {
            $kondisi = Kondisi::updateOrCreate(['nama' => $nama], [
                'deskripsi_singkat' => $desc,
                'aktif'             => true,
            ]);

            $sync = [];
            foreach ($kode as $i => $k) {
                if (isset($kriteria[$k])) {
                    $sync[$kriteria[$k]->id] = [
                        'bobot'      => $bobotArr[$i],
                        'updated_by' => $adminId,
                    ];
                }
            }
            $kondisi->kriteria()->sync($sync);
        }
    }
}
