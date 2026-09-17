<?php
namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\{User, LogAktivitas};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        return view('operator.users.index', ['usersDb' => User::orderBy('name')->get()]);
    }
    public function create()
    {
        return view('operator.users.create', ['user' => new User]);
    }
    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(['operator', 'ahli_gizi', 'keduanya', 'Operator', 'Ahli Gizi', 'Keduanya', 'Operator + Ahli Gizi'])],
            'password' => ['required', 'min:6'],
        ]);
        $data = $this->normalize($data);
        $data['is_active'] = true;
        User::create($data);
        LogAktivitas::catat("Menambah user baru: {$data['name']}");
        return redirect()->route('operator.users.index')->with('status', 'User berhasil ditambahkan.');
    }
    public function edit(User $user)
    {
        return view('operator.users.edit', ['user' => $user]);
    }
    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(['operator', 'ahli_gizi', 'keduanya', 'Operator', 'Ahli Gizi', 'Keduanya', 'Operator + Ahli Gizi'])],
        ]);
        $baru = $this->normalize($data);

        // Operator aktif terakhir tidak boleh diubah perannya
        if ($user->isOperator() && $user->is_active
            && ! in_array($baru['role'], ['operator', 'keduanya'], true)
            && $this->operatorAktifLain($user) === 0) {
            return back()->withErrors([
                'role' => 'Tidak dapat mengubah peran. Harus ada minimal satu Operator yang aktif.',
            ])->withInput();
        }

        $user->update($baru);
        LogAktivitas::catat("Mengubah user: {$user->name}");
        return redirect()->route('operator.users.index')->with('status', 'User berhasil diperbarui.');
    }
    private function normalize(array $data): array
    {
        $data['name'] = $data['nama']; unset($data['nama']);
        $map = ['Operator' => 'operator', 'Ahli Gizi' => 'ahli_gizi', 'Keduanya' => 'keduanya', 'Operator + Ahli Gizi' => 'keduanya'];
        $data['role'] = $map[$data['role']] ?? $data['role'];
        return $data;
    }

    /** Jumlah operator yang masih aktif, selain user tertentu. */
    private function operatorAktifLain(User $user): int
    {
        return User::whereIn('role', ['operator', 'keduanya'])
            ->where('is_active', true)
            ->where('id', '!=', $user->id)
            ->count();
    }

    public function toggle(User $user)
    {
        // Tidak boleh menonaktifkan akun sendiri (mencegah terkunci di tengah sesi)
        if ($user->id === Auth::id() && $user->is_active) {
            return back()->withErrors([
                'user' => 'Tidak dapat menonaktifkan akun Anda sendiri.',
            ]);
        }

        // Sistem harus selalu punya minimal satu Operator aktif
        if ($user->isOperator() && $user->is_active && $this->operatorAktifLain($user) === 0) {
            return back()->withErrors([
                'user' => 'Tidak dapat menonaktifkan. Harus ada minimal satu Operator yang aktif.',
            ]);
        }

        $user->update(['is_active' => ! $user->is_active]);
        LogAktivitas::catat(($user->is_active ? 'Mengaktifkan' : 'Menonaktifkan')." user: {$user->name}");

        return back()->with('status', 'Status user diperbarui.');
    }
}
