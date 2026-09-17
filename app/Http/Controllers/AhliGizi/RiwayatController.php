<?php
namespace App\Http\Controllers\AhliGizi;

use App\Services\MooraService;

use App\Http\Controllers\Controller;
use App\Models\{Konsultasi, Penyakit};
use Illuminate\Http\Request;

class RiwayatController extends Controller
{
    public function show(Konsultasi $konsultasi)
    {
        $konsultasi->load(['pasien.penyakit', 'ahliGizi', 'penyakit', 'hasilMenu.menu']);
        $rekArr = $konsultasi->hasilMenu->groupBy('waktu_makan')
            ->map(fn ($g) => $g->sortBy('ranking')->values()
                ->map(fn ($r) => ['menu' => $r->menu, 'yi' => $r->yi_score, 'ranking' => $r->ranking])->all())->all();
        $paket = MooraService::paketkan($rekArr);
        return view('ahligizi.riwayat.show', compact('konsultasi', 'paket'));
    }
}
