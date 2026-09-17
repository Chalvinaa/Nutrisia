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
            'tanggal_lahir' => ['required', 'date', 'before:today'],
            'berat_badan' => ['required', 'numeric', 'min:2', 'max:300'],
            'tinggi_badan' => ['required', 'numeric', 'min:30', 'max:250'],
            'aktivitas' => ['required', Rule::in(['istirahat', 'ringan', 'sedang', 'berat', 'sangat_berat'])],
            'penyakit_id' => ['nullable', 'exists:penyakit,id'],
        ];
    }

    /** Pesan validasi agar data pasien yang tidak wajar ditolak dengan jelas. */
    private function messages(): array
    {
        return [
            'nama.required'          => 'Nama pasien wajib diisi.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'jenis_kelamin.in'       => 'Jenis kelamin tidak valid.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.date'     => 'Tanggal lahir tidak valid.',
            'tanggal_lahir.before'   => 'Tanggal lahir harus sebelum hari ini.',
            'berat_badan.required'   => 'Berat badan wajib diisi.',
            'berat_badan.numeric'    => 'Berat badan harus berupa angka.',
            'berat_badan.min'        => 'Berat badan tidak wajar (minimal 2 kg).',
            'berat_badan.max'        => 'Berat badan tidak wajar (maksimal 300 kg).',
            'tinggi_badan.required'  => 'Tinggi badan wajib diisi.',
            'tinggi_badan.numeric'   => 'Tinggi badan harus berupa angka.',
            'tinggi_badan.min'       => 'Tinggi badan tidak wajar (minimal 30 cm).',
            'tinggi_badan.max'       => 'Tinggi badan tidak wajar (maksimal 250 cm).',
            'aktivitas.required'     => 'Tingkat aktivitas wajib dipilih.',
            'aktivitas.in'           => 'Tingkat aktivitas tidak valid.',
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
        $data = $request->validate($this->rules(), $this->messages());
        $data['umur'] = \Carbon\Carbon::parse($data['tanggal_lahir'])->age;
        $p = Pasien::create($data);
        LogAktivitas::catat("Menambah pasien baru: {$p->nama}");
        return redirect()->route('ahligizi.pasien.index')->with('status', 'Pasien ditambahkan.');
    }
    public function show(Pasien $pasien)
    {
        return view('ahligizi.pasien.show', ['pasienDb' => $pasien->load(['penyakit', 'konsultasi.penyakit'])]);
    }

    public function dashboard(Pasien $pasien)
    {
        $pasien->load(['penyakit', 'konsultasi.penyakit']);

        // Data konsultasi urut waktu (lama -> baru) untuk grafik
        $riwayat = $pasien->konsultasi->sortBy('created_at')->values();
        $trend = $riwayat->map(fn ($k) => [
            'tgl'    => $k->created_at->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y'),
            'tglShort' => $k->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/y'),
            'bmi'    => round((float) $k->bmi, 1),
            'kalori' => (int) $k->kebutuhan_kalori,
            'status' => $k->status_gizi,
            'penyakit' => $k->penyakit->nama ?? 'Tanpa Penyakit Penyerta',
        ])->all();

        // Riwayat penyakit penyerta yang pernah dialami (unik) + jumlah & terakhir
        $riwayatPenyakit = $pasien->konsultasi
            ->filter(fn ($k) => $k->penyakit)
            ->groupBy(fn ($k) => $k->penyakit->nama)
            ->map(fn ($grup, $nama) => [
                'nama'     => $nama,
                'jumlah'   => $grup->count(),
                'terakhir' => $grup->max('created_at')->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y'),
            ])->sortByDesc('terakhir')->values()->all();

        return view('ahligizi.pasien.dashboard', [
            'pasienDb'        => $pasien,
            'trend'           => $trend,
            'riwayatPenyakit' => $riwayatPenyakit,
        ]);
    }
    public function edit(Pasien $pasien)
    {
        return view('ahligizi.pasien.edit', [
            'pasien' => $pasien, 'daftarPenyakit' => Penyakit::where('aktif', true)->orderBy('nama')->get(),
        ]);
    }
    public function update(Request $request, Pasien $pasien)
    {
        $data = $request->validate($this->rules(), $this->messages());
        $data['umur'] = \Carbon\Carbon::parse($data['tanggal_lahir'])->age;
        $pasien->update($data);
        LogAktivitas::catat("Mengubah data pasien: {$pasien->nama}");
        return redirect()->route('ahligizi.pasien.index')->with('status', 'Data pasien diperbarui.');
    }
}
