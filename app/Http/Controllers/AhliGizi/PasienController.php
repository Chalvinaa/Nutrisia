<?php
namespace App\Http\Controllers\AhliGizi;

use App\Http\Controllers\Controller;
use App\Models\{Pasien, Penyakit, LogAktivitas};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PasienController extends Controller
{
    private function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'umur' => ['required', 'integer', 'min:1', 'max:120'],
            'berat_badan' => ['required', 'numeric', 'min:1'],
            'tinggi_badan' => ['required', 'numeric', 'min:1'],
            'aktivitas' => ['required', Rule::in(['istirahat', 'ringan', 'sedang', 'berat', 'sangat_berat'])],
            'penyakit_id' => ['nullable', 'exists:penyakit,id'],
        ];
    }
    public function index(Request $request)
    {
        return view('ahligizi.pasien.index', [
            'pasienDb' => Pasien::with('penyakit')
                ->when($request->q, fn ($q, $s) => $q->where('nama', 'like', "%$s%"))
                ->when($request->penyakit_id, fn ($q, $id) => $q->where('penyakit_id', $id))
                ->orderBy('nama')->get(),
            'daftarPenyakit' => Penyakit::where('aktif', true)->orderBy('nama')->get(),
        ]);
    }
    public function create()
    {
        return view('ahligizi.pasien.create', [
            'pasien' => new Pasien, 'daftarPenyakit' => Penyakit::where('aktif', true)->orderBy('nama')->get(),
        ]);
    }
    public function store(Request $request)
    {
        $p = Pasien::create($request->validate($this->rules()));
        LogAktivitas::catat("Menambah pasien baru: {$p->nama}");
        return redirect()->route('ahligizi.pasien.index')->with('status', 'Pasien ditambahkan.');
    }
    public function show(Pasien $pasien)
    {
        return view('ahligizi.pasien.show', ['pasienDb' => $pasien->load(['penyakit', 'konsultasi.penyakit'])]);
    }
    public function edit(Pasien $pasien)
    {
        return view('ahligizi.pasien.edit', [
            'pasien' => $pasien, 'daftarPenyakit' => Penyakit::where('aktif', true)->orderBy('nama')->get(),
        ]);
    }
    public function update(Request $request, Pasien $pasien)
    {
        $pasien->update($request->validate($this->rules()));
        LogAktivitas::catat("Mengubah data pasien: {$pasien->nama}");
        return redirect()->route('ahligizi.pasien.index')->with('status', 'Data pasien diperbarui.');
    }
}
