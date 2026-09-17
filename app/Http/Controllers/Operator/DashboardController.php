<?php
namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\{User, Pasien, Menu, Penyakit, Konsultasi, LogAktivitas};

class DashboardController extends Controller
{
    public function index()
    {
        $distMenu = collect(Menu::waktuList())->map(fn ($lbl, $key) => [
            'label' => $lbl, 'key' => $key, 'count' => Menu::where('waktu_makan', $key)->count(),
        ])->values();

        return view('operator.dashboard', [
            'totalUser'       => User::count(),
            'totalPasien'     => Pasien::count(),
            'totalMenu'       => Menu::count(),
            'totalPenyakit'   => Penyakit::where('aktif', true)->count(),
            'totalBobot'      => Penyakit::has('kriteria')->count(),
            'totalKonsultasi' => Konsultasi::count(),
            'distMenuDb'      => $distMenu,
            'recentLogs'      => LogAktivitas::with('user')->latest()->take(4)->get(),
        ]);
    }
}
