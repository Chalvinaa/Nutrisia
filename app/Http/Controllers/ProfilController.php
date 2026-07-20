<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ProfilController extends Controller
{
    // Menentukan view profil berdasar peran
    public function show()
    {
        $view = Auth::user()->isOperator() ? 'operator.profil' : 'ahli-gizi.profil';
        return view($view, ['user' => Auth::user()]);
    }

    public function updateNama(Request $request)
    {
        $data = $request->validate(['nama' => ['required', 'string', 'max:255']]);
        $user = Auth::user();
        $user->name = $data['nama'];
        $user->save();

        return back()->with('status', 'Nama berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'password_lama' => ['required'],
            'password'      => ['required', 'confirmed', Password::min(6)],
        ]);

        if (! Hash::check($data['password_lama'], Auth::user()->password)) {
            return back()->withErrors(['password_lama' => 'Password lama tidak sesuai.']);
        }

        $user = Auth::user();
        $user->password = $data['password'];
        $user->save();

        return back()->with('status', 'Password berhasil diperbarui.');
    }
}
