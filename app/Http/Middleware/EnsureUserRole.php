<?php
namespace App\Http\Middleware;

use App\Http\Controllers\AuthController;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    /**
     * Dipakai di route: ->middleware('role:operator') atau 'role:ahli_gizi'
     * Peran diambil dari akun yang login (kolom users.role).
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // Akun dinonaktifkan saat sesi masih berjalan → keluarkan
        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')
                ->withErrors(['email' => 'Akun Anda dinonaktifkan. Hubungi Operator.']);
        }

        // Salah area → arahkan ke beranda sesuai perannya sendiri.
        // Akun peran ganda ('keduanya') dapat mengakses kedua area.
        $boleh = ($role === 'operator'  && $user->isOperator())
              || ($role === 'ahli_gizi' && $user->isAhliGizi());
        if (! $boleh) {
            return redirect(AuthController::beranda($user));
        }

        return $next($request);
    }
}
