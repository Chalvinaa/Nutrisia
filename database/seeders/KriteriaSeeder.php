<?php
namespace Database\Seeders;

use App\Models\Kriteria;
use Illuminate\Database\Seeder;

class KriteriaSeeder extends Seeder
{
    public function run(): void
    {
        // 6 kriteria (tanpa Gula — berkorelasi dengan Karbohidrat).
        // Protein & Serat = benefit; sisanya = cost.
        $data = [
            ['nama' => 'Kalori',      'id_kriteria' => 'kalori',      'tipe' => 'cost'],
            ['nama' => 'Karbohidrat', 'id_kriteria' => 'karbohidrat', 'tipe' => 'cost'],
            ['nama' => 'Protein',     'id_kriteria' => 'protein',     'tipe' => 'benefit'],
            ['nama' => 'Lemak',       'id_kriteria' => 'lemak',       'tipe' => 'cost'],
            ['nama' => 'Natrium',     'id_kriteria' => 'natrium',     'tipe' => 'cost'],
            ['nama' => 'Serat',       'id_kriteria' => 'serat',       'tipe' => 'benefit'],
        ];
        foreach ($data as $d) {
            Kriteria::updateOrCreate(['id_kriteria' => $d['id_kriteria']], $d);
        }
    }
}
