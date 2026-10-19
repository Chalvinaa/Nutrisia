<?php
namespace App\Http\Controllers\PetugasGizi;

use App\Services\MooraService;

use App\Http\Controllers\Controller;
use App\Models\{Konsultasi, Penyakit};
use Illuminate\Http\Request;

class RiwayatController extends Controller
{
    public function show(Konsultasi $konsultasi)
    {
        $konsultasi->load(['pasien.penyakit', 'petugasGizi', 'penyakit', 'hasilMenu.menu']);
        $rekArr = $konsultasi->hasilMenu->groupBy('waktu_makan')
            ->map(fn ($g) => $g->sortBy('ranking')->values()
                ->map(fn ($r) => ['menu' => $r->menu, 'yi' => $r->yi_score, 'ranking' => $r->ranking])->all())->all();
        $paket = MooraService::paketkan($rekArr);
        return view('petugasgizi.riwayat.show', compact('konsultasi', 'paket'));
    }

    public function detailPerhitungan(Konsultasi $konsultasi, MooraService $moora)
    {
        // Detail perhitungan MOORA untuk konsultasi lama (riwayat).
        // Memakai penyakit penyerta dan kebutuhan kalori yang TERSIMPAN pada
        // konsultasi tersebut, sehingga filter kalori mengikuti kondisi saat itu.
        $konsultasi->load(['pasien', 'penyakit.kriteria']);
        $pasien        = $konsultasi->pasien;
        $penyakitPakai = $konsultasi->penyakit;
        // Konsultasi baru: tampilkan data TERSIMPAN (bobot, jenis, dan nilai saat itu) agar riwayat tidak berubah.
        // Konsultasi lama tanpa data tersimpan: dihitung ulang dari pengaturan saat ini.
        $detailMoora = $moora->detailTersimpan($konsultasi);
        if (empty($detailMoora) && $penyakitPakai) {
            $detailMoora = $moora->detailPerWaktu($penyakitPakai, (float) $konsultasi->kebutuhan_kalori);
        }
        $backUrl   = route('petugasgizi.riwayat.show', $konsultasi->getKey());
        $backLabel = 'Kembali ke Riwayat Konsultasi';

        return view('petugasgizi.konsultasi.detail', compact('pasien', 'penyakitPakai', 'detailMoora', 'backUrl', 'backLabel'));
    }
}
