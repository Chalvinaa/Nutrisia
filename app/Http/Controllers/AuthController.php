<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /** Tujuan setelah login, ditentukan oleh peran akun. */
    public static function beranda(User $user): string
    {
        return $user->isKepalaGizi() ? '/kepala-gizi/dashboard' : '/petugas-gizi/dashboard';
    }

    public function showLogin()
    {
        if (Auth::check()) {
            return redirect(self::beranda(Auth::user()));
        }
        return view('auth.login', ['kepalaGiziLogin' => false]);
    }

    /** Halaman login khusus Kepala Gizi (menampilkan tautan lupa kata sandi). */
    public function showKepalaGiziLogin()
    {
        if (Auth::check()) {
            return redirect(self::beranda(Auth::user()));
        }
        return view('auth.login', ['kepalaGiziLogin' => true]);
    }

    public function login(Request $request)
    {
        // Login memakai EMAIL + PASSWORD
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        // Batasi percobaan: 5x per menit per email+IP
        $kunci = Str::lower($data['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            $detik = RateLimiter::availableIn($kunci);
            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$detik} detik.",
            ]);
        }

        $user = User::where('email', $data['email'])->first();

        // Password wajib tersimpan sebagai hash bcrypt. Bila ada akun yang
        // dibuat manual lewat phpMyAdmin dengan password teks polos, jangan
        // sampai aplikasi error 500 — perlakukan sebagai kredensial salah.
        $hashSah = $user && str_starts_with((string) $user->password, '$2y$');

        // Email tidak terdaftar, hash tidak sah, atau password salah
        if (! $user || ! $hashSah || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($kunci, 60);
            return back()
                ->withErrors(['email' => 'Email atau password salah.'])
                ->onlyInput('email');
        }

        // Kredensial benar, tetapi akun dinonaktifkan Kepala Gizi
        if (! $user->is_active) {
            RateLimiter::hit($kunci, 60);
            return back()
                ->withErrors(['email' => 'Akun Anda dinonaktifkan. Hubungi Kepala Gizi.'])
                ->onlyInput('email');
        }

        RateLimiter::clear($kunci);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();


        // Sistem menentukan tujuan berdasarkan peran akun
        return redirect(self::beranda($user));
    }

    public function logout(Request $request)
    {

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah keluar dari sistem.');
    }
}
