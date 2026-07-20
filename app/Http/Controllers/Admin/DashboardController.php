<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{User, Pasien, Menu, Kondisi, Konsultasi};

class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard', [
            'totalUser'       => User::count(),
            'totalPasien'     => Pasien::count(),
            'totalMenu'       => Menu::count(),
            'totalKondisi'    => Kondisi::where('aktif', true)->count(),
            'totalKonsultasi' => Konsultasi::count(),
            'konsultasiHariIni'   => Konsultasi::whereDate('created_at', today())->count(),
            'konsultasiBulanIni'  => Konsultasi::whereMonth('created_at', now()->month)
                                               ->whereYear('created_at', now()->year)->count(),
        ]);
    }
}
