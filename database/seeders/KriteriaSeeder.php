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
            ['nama' => 'Kalori',      'kode' => 'kalori',      'tipe' => 'cost'],
            ['nama' => 'Karbohidrat', 'kode' => 'karbohidrat', 'tipe' => 'cost'],
            ['nama' => 'Protein',     'kode' => 'protein',     'tipe' => 'benefit'],
            ['nama' => 'Lemak',       'kode' => 'lemak',       'tipe' => 'cost'],
            ['nama' => 'Natrium',     'kode' => 'natrium',     'tipe' => 'cost'],
            ['nama' => 'Serat',       'kode' => 'serat',       'tipe' => 'benefit'],
        ];
        foreach ($data as $d) {
            Kriteria::updateOrCreate(['kode' => $d['kode']], $d);
        }
    }
}
