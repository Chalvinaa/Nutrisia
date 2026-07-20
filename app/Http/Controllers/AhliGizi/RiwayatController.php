<?php
namespace App\Http\Controllers\AhliGizi;

use App\Http\Controllers\Controller;
use App\Models\{Konsultasi, Penyakit};
use Illuminate\Http\Request;

class RiwayatController extends Controller
{
    public function index(Request $request)
    {
        return view('ahligizi.riwayat.index', [
            'riwayatDb' => Konsultasi::with(['pasien', 'penyakit', 'ahliGizi'])
                ->when($request->q, fn ($q, $s) => $q->whereHas('pasien', fn ($p) => $p->where('nama', 'like', "%$s%")))
                ->when($request->dari, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                ->when($request->sampai, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
                ->latest()->get(),
            'daftarPenyakit' => Penyakit::orderBy('nama')->get(),
        ]);
    }
    public function show(Konsultasi $konsultasi)
    {
        $konsultasi->load(['pasien.penyakit', 'ahliGizi', 'penyakit', 'hasilMenu.menu']);
        $rekomendasi = $konsultasi->hasilMenu->groupBy('waktu_makan')->map(fn ($g) => $g->sortBy('ranking')->values());
        return view('ahligizi.riwayat.show', compact('konsultasi', 'rekomendasi'));
    }
}
