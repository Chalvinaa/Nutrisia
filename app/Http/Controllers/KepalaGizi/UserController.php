<?php
namespace App\Http\Controllers\KepalaGizi;

use App\Http\Controllers\Controller;
use App\Models\{User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        return view('kepalagizi.users.index', ['usersDb' => User::orderBy('name')->get()]);
    }
    private function pesan(): array
    {
        return [
            'nip.required' => 'NIP wajib diisi.',
            'nip.digits'   => 'NIP harus terdiri dari 18 digit angka.',
            'nip.unique'   => 'NIP ini sudah terdaftar pada user lain.',
        ];
    }

    public function create()
    {
        return view('kepalagizi.users.create', ['user' => new User]);
    }
    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'nip' => ['required', 'digits:18', 'unique:user,nip'],
            'username' => ['required', 'string', 'max:50', 'unique:user,username'],
            'email' => ['required', 'email', 'max:100', 'unique:user,email'],
            'role' => ['required', Rule::in(['kepala_gizi', 'petugas_gizi', 'keduanya', 'Kepala Gizi', 'Petugas Gizi', 'Kepala Gizi dan Petugas Gizi'])],
            'password' => ['required', 'min:6'],
        ], $this->pesan());
        $data = $this->normalize($data);
        $data['is_active'] = true;
        $data['sandi_terakhir'] = $data['password']; // catat versi teks untuk bantuan lupa sandi
        User::create($data);
        return redirect()->route('kepalagizi.users.index')->with('status', 'User berhasil ditambahkan.');
    }
    public function edit(User $user)
    {
        return view('kepalagizi.users.edit', ['user' => $user]);
    }
    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'nip' => ['required', 'digits:18', Rule::unique('user', 'nip')->ignore($user->getKey(), 'nip')],
            'username' => ['required', 'string', 'max:50', Rule::unique('user', 'username')->ignore($user->getKey(), 'nip')],
            'email' => ['required', 'email', 'max:100', Rule::unique('user', 'email')->ignore($user->getKey(), 'nip')],
            'role' => ['required', Rule::in(['kepala_gizi', 'petugas_gizi', 'keduanya', 'Kepala Gizi', 'Petugas Gizi', 'Kepala Gizi dan Petugas Gizi'])],
            'password' => ['nullable', 'string', 'min:6'],
        ], [
            'password.min' => 'Password baru minimal 6 karakter.',
        ] + $this->pesan());

        // Password diproses terpisah agar tidak ikut ter-update saat dikosongkan
        $sandiBaru = $data['password'] ?? null;
        unset($data['password']);

        $baru = $this->normalize($data);

        // Kepala Gizi aktif terakhir tidak boleh diubah perannya
        if ($user->isKepalaGizi() && $user->is_active
            && ! in_array($baru['role'], ['kepala_gizi', 'keduanya'], true)
            && $this->kepalaGiziAktifLain($user) === 0) {
            return back()->withErrors([
                'role' => 'Tidak dapat mengubah peran. Harus ada minimal satu Kepala Gizi yang aktif.',
            ])->withInput();
        }

        $user->update($baru);

        // Setel/reset password bila kepala gizi mengisinya
        if (! empty($sandiBaru)) {
            $user->password = $sandiBaru;
            $user->sandi_terakhir = $sandiBaru; // catat versi teks untuk bantuan lupa sandi
            $user->save();
        }

        return redirect()->route('kepalagizi.users.index')->with('status', 'User berhasil diperbarui.');
    }
    private function normalize(array $data): array
    {
        $data['name'] = $data['nama']; unset($data['nama']);
        $map = ['Kepala Gizi' => 'kepala_gizi', 'Petugas Gizi' => 'petugas_gizi', 'Kepala Gizi dan Petugas Gizi' => 'keduanya'];
        $data['role'] = $map[$data['role']] ?? $data['role'];
        return $data;
    }

    /** Jumlah kepala gizi yang masih aktif, selain user tertentu. */
    private function kepalaGiziAktifLain(User $user): int
    {
        return User::whereIn('role', ['kepala_gizi', 'keduanya'])
            ->where('is_active', true)
            ->where('nip', '!=', $user->getKey())
            ->count();
    }

    public function toggle(User $user)
    {
        // Tidak boleh menonaktifkan akun sendiri (mencegah terkunci di tengah sesi)
        if ($user->getKey() === Auth::id() && $user->is_active) {
            return back()->withErrors([
                'user' => 'Tidak dapat menonaktifkan akun Anda sendiri.',
            ]);
        }

        // Sistem harus selalu punya minimal satu Kepala Gizi aktif
        if ($user->isKepalaGizi() && $user->is_active && $this->kepalaGiziAktifLain($user) === 0) {
            return back()->withErrors([
                'user' => 'Tidak dapat menonaktifkan. Harus ada minimal satu Kepala Gizi yang aktif.',
            ]);
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('status', 'Status user diperbarui.');
    }
}
