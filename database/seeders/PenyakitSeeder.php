<?php
namespace Database\Seeders;

use App\Models\Kriteria;
use App\Models\Penyakit;
use Illuminate\Database\Seeder;

class PenyakitSeeder extends Seeder
{
    public function run(): void
    {
        // Urutan mengikuti kode kriteria di bawah
        $kode = ['kalori', 'karbohidrat', 'protein', 'lemak', 'natrium', 'serat'];
        $kriteria = Kriteria::whereIn('id_kriteria', $kode)->get()->keyBy('id_kriteria');

        // [nama, deskripsi, bobot[], jenis[]]
        // Jenis (cost/benefit) DAPAT BERBEDA antar penyakit. Contoh penting:
        //  - Protein = BENEFIT pada Ulkus Diabetikum (mempercepat penyembuhan luka)
        //  - Protein = COST    pada Nefropati Diabetik (asupan protein dibatasi)
        $daftar = [
            [
                'Hipertensi', 'Batasi natrium, tingkatkan kalium.',
                // Bobot dari petugas gizi (kepentingan 6,6,6,3,8,5 / total 34) -> Natrium tertinggi
                [0.1765, 0.1765, 0.1765, 0.0882, 0.2353, 0.1471],
                ['cost', 'cost', 'benefit', 'cost', 'cost', 'benefit'],
            ],
            [
                'Nefropati Diabetik', 'Batasi protein & natrium sesuai tahap penyakit ginjal.',
                [0.15, 0.15, 0.25, 0.15, 0.20, 0.10],
                ['cost', 'cost', 'cost', 'cost', 'cost', 'benefit'],   // protein dibatasi
            ],
            [
                'Jantung/Kardiovaskular', 'Rendah lemak jenuh & natrium.',
                [0.20, 0.15, 0.15, 0.25, 0.15, 0.10],
                ['cost', 'cost', 'benefit', 'cost', 'cost', 'benefit'],
            ],
            [
                'Neuropati Diabetik', 'Kontrol gula darah, cukupi vitamin B.',
                [0.20, 0.20, 0.15, 0.15, 0.15, 0.15],
                ['cost', 'cost', 'benefit', 'cost', 'cost', 'benefit'],
            ],
            [
                'Retinopati Diabetik', 'Kendalikan glukosa & tekanan darah.',
                [0.20, 0.20, 0.15, 0.15, 0.20, 0.10],
                ['cost', 'cost', 'benefit', 'cost', 'cost', 'benefit'],
            ],
            [
                'Ulkus Diabetikum', 'Tinggi protein untuk penyembuhan luka.',
                [0.15, 0.15, 0.30, 0.15, 0.15, 0.10],
                ['cost', 'cost', 'benefit', 'cost', 'cost', 'benefit'], // protein ditinggikan
            ],
            [
                'Tanpa Penyakit Penyerta', 'Diet diabetes standar.',
                [0.20, 0.20, 0.15, 0.15, 0.15, 0.15],
                ['cost', 'cost', 'benefit', 'cost', 'cost', 'benefit'],
            ],
        ];

        foreach ($daftar as [$nama, $desc, $bobot, $jenis]) {
            $p = Penyakit::updateOrCreate(['nama' => $nama], [
                'deskripsi' => $desc,
                'aktif'     => true,
            ]);

            $sync = [];
            foreach ($kode as $i => $k) {
                if (! isset($kriteria[$k])) {
                    continue;
                }
                $sync[$kriteria[$k]->getKey()] = [
                    'bobot' => $bobot[$i],
                    'tipe'  => $jenis[$i],
                ];
            }
            $p->setBobot($sync);
        }
    }
}
