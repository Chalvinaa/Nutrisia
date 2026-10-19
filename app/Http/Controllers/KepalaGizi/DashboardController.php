<?php
namespace App\Http\Controllers\KepalaGizi;

use App\Http\Controllers\Controller;
use App\Models\{User, Pasien, Menu, Penyakit, Konsultasi};

class DashboardController extends Controller
{
    public function index()
    {
        $distMenu = collect(Menu::waktuList())->map(fn ($lbl, $key) => [
            'label' => $lbl, 'key' => $key, 'count' => Menu::where('waktu_makan', $key)->count(),
        ])->values();

        return view('kepalagizi.dashboard', [
            'totalUser'       => User::count(),
            'totalPasien'     => Pasien::count(),
            'totalMenu'       => Menu::count(),
            'totalPenyakit'   => Penyakit::where('aktif', true)->count(),
            'totalBobot'      => Penyakit::has('kriteria')->count(),
            'totalKonsultasi' => Konsultasi::count(),
            'distMenuDb'      => $distMenu,
        ]);
    }
}
