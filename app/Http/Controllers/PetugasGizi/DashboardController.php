<?php
namespace App\Http\Controllers\PetugasGizi;

use App\Http\Controllers\Controller;
use App\Models\{Pasien, Konsultasi};

class DashboardController extends Controller
{
    public function index()
    {

        // Data grafik garis: sebaran umur per penyakit penyerta, dihitung dari pasien terdaftar.
        $semua = Pasien::with('penyakit:id_penyakit,nama')->get(['no_erm', 'tanggal_lahir', 'jenis_kelamin', 'id_penyakit']);

        $kelompokUmur = [
            ['label' => '< 40',  'min' => 0,  'max' => 39],
            ['label' => '40–49', 'min' => 40, 'max' => 49],
            ['label' => '50–59', 'min' => 50, 'max' => 59],
            ['label' => '60–69', 'min' => 60, 'max' => 69],
            ['label' => '≥ 70',  'min' => 70, 'max' => 200],
        ];
        $seri = [];
        foreach ($semua as $ps) {
            if ($ps->umur === null) continue;
            $nama = $ps->penyakit->nama ?? 'Tanpa Penyakit Penyerta';
            foreach ($kelompokUmur as $gi => $g) {
                if ($ps->umur >= $g['min'] && $ps->umur <= $g['max']) {
                    $seri[$nama] ??= array_fill(0, count($kelompokUmur), 0);
                    $seri[$nama][$gi]++;
                    break;
                }
            }
        }
        // Seri dengan jumlah pasien terbanyak ditaruh paling bawah tumpukan
        uasort($seri, fn ($a, $b) => array_sum($b) <=> array_sum($a));
        $sebaranUmur = [
            'kelompok'  => array_column($kelompokUmur, 'label'),
            'seri'      => collect($seri)->map(fn ($v, $nama) => ['nama' => $nama, 'nilai' => $v])->values()->all(),
            'tanpaUmur' => $semua->whereNull('tanggal_lahir')->count(),
        ];

        return view('petugasgizi.dashboard', [
            'totalPasien'        => Pasien::count(),
            'totalKonsultasi'    => Konsultasi::count(),
            'konsultasiHariIni'  => Konsultasi::whereDate('created_at', today())->count(),
            'konsultasiBulanIni' => Konsultasi::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
            'sebaranUmur'        => $sebaranUmur,
        ]);
    }
}
