<?php
namespace App\Http\Controllers\AhliGizi;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns_Profil;
use Illuminate\Http\Request;

class ProfilController extends Controller
{
    use Concerns_Profil {
        update as protected updateBawaan;
    }

    protected function profilView(): string { return 'ahligizi.profil.edit'; }

    /**
     * Ahli Gizi TIDAK boleh mengubah informasi akun (nama/username/email).
     * Perubahan itu hanya lewat Operator → Manajemen User.
     * Ahli Gizi hanya dapat mengubah password (method password() dari trait).
     */
    public function update(Request $request)
    {
        return back()->withErrors([
            'nama' => 'Informasi akun hanya dapat diubah oleh Operator. Anda hanya dapat mengubah password.',
        ]);
    }
}
