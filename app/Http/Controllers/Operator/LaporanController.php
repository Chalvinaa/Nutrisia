<?php
namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\{Pasien, Konsultasi, Menu, LogAktivitas};
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public function index()
    {
        return view('operator.laporan.index', [
            'jmlPasien' => Pasien::count(),
            'jmlKonsultasi' => Konsultasi::count(),
            'jmlMenu' => Menu::count(),
        ]);
    }
    public function show(Request $request, string $jenis)
    {
        // Filter waktu makan khusus laporan Data Menu
        $waktu = $request->get('waktu');
        if ($waktu !== null && ! array_key_exists($waktu, Menu::WAKTU)) {
            $waktu = null;
        }

        $data = match ($jenis) {
            // Sertakan tanggal konsultasi terakhir tiap pasien
            'pasien'     => Pasien::with('penyakit')
                                ->withMax('konsultasi', 'created_at')
                                ->orderBy('nama')->get(),
            'konsultasi' => Konsultasi::with(['pasien', 'ahliGizi', 'penyakit', 'hasilMenu.menu'])->latest()->get(),
            'menu'       => Menu::when($waktu, fn ($q) => $q->where('waktu_makan', $waktu))
                                ->orderBy('waktu_makan')->orderBy('nama')->get(),
            'aktivitas'  => LogAktivitas::with('user')->latest()->get(),
            default      => abort(404),
        };
        return view('operator.laporan.show', [
            'jenis'  => $jenis,
            'dataDb' => $data,
            'waktu'  => $waktu,
        ]);
    }
}
