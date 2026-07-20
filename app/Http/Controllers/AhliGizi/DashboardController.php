<?php
namespace App\Http\Controllers\AhliGizi;

use App\Http\Controllers\Controller;
use App\Models\{Pasien, Konsultasi, Penyakit};

class DashboardController extends Controller
{
    public function index()
    {
        $distribusi = Penyakit::withCount('pasien')->orderByDesc('pasien_count')->get()
            ->map(fn ($p) => ['nama' => $p->nama, 'count' => $p->pasien_count]);

        return view('ahligizi.dashboard', [
            'totalPasien'        => Pasien::count(),
            'totalKonsultasi'    => Konsultasi::count(),
            'konsultasiHariIni'  => Konsultasi::whereDate('created_at', today())->count(),
            'konsultasiBulanIni' => Konsultasi::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
            'riwayatDb'          => Konsultasi::with(['pasien', 'penyakit'])->latest()->take(5)->get(),
            'distribusiDb'       => $distribusi,
        ]);
    }
}
