<?php
namespace App\Http\Controllers\PetugasGizi;

use App\Http\Controllers\Controller;
use App\Models\Menu;

class MenuController extends Controller
{
    private function valid(string $kategori): string
    {
        abort_unless(array_key_exists($kategori, Menu::waktuList()), 404);
        return $kategori;
    }

    /** Daftar menu hanya-baca untuk Petugas Gizi (tanpa aksi). */
    public function index(string $kategori = 'pagi')
    {
        $this->valid($kategori);
        return view('petugasgizi.menu.index', [
            'kategori' => $kategori,
            'menusDb'  => Menu::where('waktu_makan', $kategori)->urutKode()->get(),
        ]);
    }
}
