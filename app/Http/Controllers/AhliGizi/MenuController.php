<?php
namespace App\Http\Controllers\AhliGizi;

use App\Http\Controllers\Controller;
use App\Models\Menu;

class MenuController extends Controller
{
    private function valid(string $kategori): string
    {
        abort_unless(array_key_exists($kategori, Menu::waktuList()), 404);
        return $kategori;
    }

    /** Daftar menu hanya-baca untuk Ahli Gizi (tanpa aksi). */
    public function index(string $kategori = 'pagi')
    {
        $this->valid($kategori);
        return view('ahligizi.menu.index', [
            'kategori' => $kategori,
            'menusDb'  => Menu::where('waktu_makan', $kategori)->orderBy('id')->get(),
        ]);
    }
}
