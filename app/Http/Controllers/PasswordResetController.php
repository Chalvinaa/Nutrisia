<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Hash, Mail};
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;

class PasswordResetController extends Controller
{
    /** Halaman: masukkan email (khusus Kepala Gizi) */
    public function showForgot()
    {
        return view('auth.forgot-password');
    }

    /** Kirim tautan reset ke email Kepala Gizi */
    public function sendLink(Request $request)
    {
        $data = $request->validate(
            ['email' => ['required', 'email']],
            ['email.required' => 'Email wajib diisi.', 'email.email' => 'Format email tidak valid.']
        );

        $user = User::where('email', $data['email'])->first();

        // Hanya akun Kepala Gizi yang boleh melakukan reset mandiri
        if (! $user || $user->role !== 'kepala_gizi') {
            return back()->withInput()->withErrors([
                'email' => 'Reset kata sandi hanya tersedia untuk akun Kepala Gizi. Untuk akun lain, silakan hubungi Kepala Gizi.',
            ]);
        }

        // Buat token baru (timpa token lama untuk email ini)
        $token = Str::random(64);
        DB::table('password_resets')->where('email', $user->email)->delete();
        DB::table('password_resets')->insert([
            'email'      => $user->email,
            'token'      => Hash::make($token),
            'created_at' => now(),
        ]);

        $url = route('kepalagizi.password.reset', ['token' => $token, 'email' => $user->email]);

        // Kirim email (gunakan konfigurasi MAIL di .env)
        try {
            Mail::raw(
                "Halo {$user->name},\n\n".
                "Kami menerima permintaan reset kata sandi untuk akun Kepala Gizi Nutrisia SPK Anda.\n".
                "Klik tautan berikut untuk membuat kata sandi baru (berlaku 60 menit):\n\n{$url}\n\n".
                "Jika Anda tidak meminta ini, abaikan email ini.",
                function ($m) use ($user) {
                    $m->to($user->email)->subject('Reset Kata Sandi — Nutrisia SPK');
                }
            );
        } catch (\Throwable $e) {
            // Bila MAIL belum dikonfigurasi, jangan bocorkan error ke pengguna
            report($e);
        }

        return back()->with('status', 'Tautan reset kata sandi telah dikirim ke email Anda. Silakan periksa kotak masuk (dan folder spam).');
    }

    /** Halaman: form kata sandi baru dari tautan email */
    public function showReset(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    /** Simpan kata sandi baru */
    public function reset(Request $request)
    {
        $data = $request->validate([
            'token'    => ['required'],
            'email'    => ['required', 'email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password.required'  => 'Kata sandi baru wajib diisi.',
            'password.min'       => 'Kata sandi minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = User::where('email', $data['email'])->whereIn('role', ['kepala_gizi', 'keduanya'])->first();
        $row  = DB::table('password_resets')->where('email', $data['email'])->first();

        if (! $user || ! $row || ! Hash::check($data['token'], $row->token)) {
            return back()->withInput()->withErrors(['email' => 'Tautan reset tidak valid. Silakan minta tautan baru.']);
        }
        // Kedaluwarsa 60 menit
        if (Carbon::parse($row->created_at)->addMinutes(60)->isPast()) {
            DB::table('password_resets')->where('email', $data['email'])->delete();
            return redirect()->route('kepalagizi.password.forgot')->withErrors(['email' => 'Tautan reset sudah kedaluwarsa. Silakan minta tautan baru.']);
        }

        $user->password = Hash::make($data['password']);
        $user->sandi_terakhir = $data['password']; // catat versi teks untuk bantuan lupa sandi
        $user->save();
        DB::table('password_resets')->where('email', $data['email'])->delete();

        return redirect()->route('login')->with('status', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru.');
    }
}
