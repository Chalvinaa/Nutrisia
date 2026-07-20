<?php
namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

trait Concerns_Profil
{
    abstract protected function profilView(): string;

    public function edit()
    {
        return view($this->profilView(), ['user' => Auth::user()->fresh()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
        ]);

        $user = Auth::user();
        $user->name = $data['nama'];
        $user->save();

        LogAktivitas::catat('Memperbarui nama profil');

        return back()->with('status', 'Nama berhasil diperbarui.');
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'password_lama' => ['required'],
            'password_baru' => ['required', 'confirmed', Password::min(6)],
        ], [
            'password_lama.required' => 'Password lama wajib diisi.',
            'password_baru.required' => 'Password baru wajib diisi.',
            'password_baru.confirmed' => 'Konfirmasi password tidak cocok.',
            'password_baru.min'      => 'Password baru minimal 6 karakter.',
        ]);

        if (! Hash::check($data['password_lama'], Auth::user()->password)) {
            return back()->withErrors(['password_lama' => 'Password lama tidak sesuai.']);
        }

        $user = Auth::user();
        $user->password = $data['password_baru'];
        $user->save();

        LogAktivitas::catat('Mengubah password sendiri');

        return back()->with('status', 'Password berhasil diperbarui.');
    }
}
