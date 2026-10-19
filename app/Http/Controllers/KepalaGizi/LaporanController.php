<?php
namespace App\Http\Controllers\KepalaGizi;

use App\Http\Controllers\Controller;
use App\Models\{Pasien, Konsultasi, Menu};
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public function index()
    {
        return view('kepalagizi.laporan.index', [
            'jmlPasien' => Pasien::count(),
            'jmlKonsultasi' => Konsultasi::count(),
            'jmlMenu' => Menu::count(),
        ]);
    }
    public function show(Request $request, string $jenis)
    {
        // Filter waktu makan khusus laporan Data Menu
        $waktu = $request->get('waktu');
        if ($waktu !== null && ! array_key_exists($waktu, Menu::waktuList())) {
            $waktu = null;
        }

        $data = match ($jenis) {
            // Sertakan tanggal konsultasi terakhir tiap pasien
            'pasien'     => Pasien::with('penyakit')
                                ->withMax('konsultasi', 'created_at')
                                ->orderBy('nama')->get(),
            'konsultasi' => Konsultasi::with(['pasien', 'petugasGizi', 'penyakit'])->latest()->get(),
            'menu'       => Menu::when($waktu, fn ($q) => $q->where('waktu_makan', $waktu))
                                ->orderBy('waktu_makan')->orderBy('nama')->get(),
            default      => abort(404),
        };
        return view('kepalagizi.laporan.show', [
            'jenis'  => $jenis,
            'dataDb' => $data,
            'waktu'  => $waktu,
        ]);
    }
}
