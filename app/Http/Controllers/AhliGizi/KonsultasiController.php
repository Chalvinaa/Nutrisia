<?php
namespace App\Http\Controllers\AhliGizi;

use App\Http\Controllers\Controller;
use App\Models\{Pasien, Penyakit, Konsultasi, KonsultasiMenu, LogAktivitas};
use App\Services\MooraService;
use App\Services\NutritionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KonsultasiController extends Controller
{
    // Daftar pasien untuk memulai konsultasi
    public function index(Request $request)
    {
        return view('ahligizi.konsultasi.index', [
            'pasienDb' => Pasien::with('penyakit')
                ->when($request->q, fn ($q, $s) => $q->where('nama', 'like', "%$s%"))
                ->orderBy('nama')->get(),
            'daftarPenyakit' => Penyakit::where('aktif', true)->orderBy('nama')->get(),
        ]);
    }

    // Langkah 1/2: ringkasan & form data pasien (butuh ?pasien_id=)
    /**
     * Pastikan pasien memiliki penyakit untuk perhitungan. Bila belum (data lama
     * dengan penyakit_id null), pakai record "Tanpa Penyakit Penyerta" yang
     * bobotnya dikelola Operator, sehingga sisi Operator & Ahli Gizi selalu
     * memakai bobot yang sama.
     */
    private function pastikanPenyakit(Pasien $pasien): ?\App\Models\Penyakit
    {
        if ($pasien->penyakit) {
            return $pasien->penyakit;
        }
        return \App\Models\Penyakit::where('nama', 'Tanpa Penyakit Penyerta')->first();
    }

    public function create(Request $request, NutritionService $gizi)
    {
        $pasien = Pasien::with('penyakit')->find($request->pasien_id);
        if (! $pasien) return redirect()->route('ahligizi.konsultasi.index')
            ->with('status', 'Pilih pasien terlebih dahulu.');

        $hitung = $gizi->hitung($pasien);
        $penyakitPakai = $this->pastikanPenyakit($pasien);
        $bobot = $penyakitPakai
            ? $penyakitPakai->load('kriteria')->kriteria->mapWithKeys(fn ($k) => [$k->nama => (float) $k->pivot->bobot])
            : collect();

        $daftarPenyakit = \App\Models\Penyakit::where('aktif', true)->orderBy('nama')->get();

        return view('ahligizi.konsultasi.create', compact('pasien', 'hitung', 'bobot', 'daftarPenyakit'));
    }

    // Simpan hasil edit data pasien lalu lanjut ke perhitungan MOORA
    public function proses(Request $request)
    {
        $data = $request->validate([
            'pasien_id'     => ['required', 'exists:pasien,id'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'umur'          => ['required', 'integer', 'min:1', 'max:120'],
            'berat_badan'   => ['required', 'numeric', 'min:1', 'max:400'],
            'tinggi_badan'  => ['required', 'numeric', 'min:1', 'max:250'],
            'aktivitas'     => ['required', Rule::in(['istirahat', 'ringan', 'sedang', 'berat', 'sangat_berat'])],
            'penyakit_id'   => ['nullable', 'exists:penyakit,id'],
        ]);

        $pasien = Pasien::findOrFail($data['pasien_id']);
        $pasien->update([
            'jenis_kelamin' => $data['jenis_kelamin'],
            'umur'          => $data['umur'],
            'berat_badan'   => $data['berat_badan'],
            'tinggi_badan'  => $data['tinggi_badan'],
            'aktivitas'     => $data['aktivitas'],
            'penyakit_id'   => $data['penyakit_id'] ?? null,
        ]);
        LogAktivitas::catat("Memperbarui data pasien untuk konsultasi: {$pasien->nama}");

        return redirect()->route('ahligizi.konsultasi.hasil', ['pasien_id' => $pasien->id]);
    }

    // Jalankan MOORA & tampilkan hasil (belum disimpan)
    public function hasil(Request $request, MooraService $moora, NutritionService $gizi)
    {
        $pasien = Pasien::with('penyakit')->findOrFail($request->pasien_id);
        $hitung = $gizi->hitung($pasien);
        $penyakitPakai = $this->pastikanPenyakit($pasien);
        $rekomendasi = $penyakitPakai
            ? $moora->rekomendasi($penyakitPakai->load('kriteria'))
            : [];

        return view('ahligizi.konsultasi.hasil', compact('pasien', 'hitung', 'rekomendasi'));
    }

    // Simpan hasil konsultasi + catatan
    public function store(Request $request, MooraService $moora, NutritionService $gizi)
    {
        $request->validate([
            'pasien_id' => ['required', 'exists:pasien,id'],
            'catatan'   => ['nullable', 'string'],
        ]);
        $pasien = Pasien::with('penyakit')->findOrFail($request->pasien_id);
        $hitung = $gizi->hitung($pasien);
        $penyakitPakai = $this->pastikanPenyakit($pasien);
        $rekomendasi = $penyakitPakai ? $moora->rekomendasi($penyakitPakai->load('kriteria')) : [];

        $konsultasi = DB::transaction(function () use ($pasien, $hitung, $rekomendasi, $request) {
            $k = Konsultasi::create([
                'pasien_id' => $pasien->id, 'user_id' => Auth::id(), 'penyakit_id' => $pasien->penyakit_id,
                // Snapshot data fisik pasien saat konsultasi ini dibuat
                'snap_jenis_kelamin' => $pasien->jenis_kelamin, 'snap_umur' => $pasien->umur,
                'snap_berat_badan' => $pasien->berat_badan, 'snap_tinggi_badan' => $pasien->tinggi_badan,
                'snap_aktivitas' => $pasien->aktivitas,
                'bmi' => $hitung['bmi'], 'status_gizi' => $hitung['status_gizi'],
                'kebutuhan_kalori' => $hitung['kalori'], 'keb_karbohidrat' => $hitung['karbohidrat'],
                'keb_protein' => $hitung['protein'], 'keb_lemak' => $hitung['lemak'],
                'keb_natrium' => $hitung['natrium'], 'keb_serat' => $hitung['serat'],
                'catatan' => $request->catatan,
            ]);
            foreach ($rekomendasi as $waktu => $hasil) {
                foreach ($hasil as $row) {
                    KonsultasiMenu::create([
                        'konsultasi_id' => $k->id, 'menu_id' => $row['menu']->id,
                        'waktu_makan' => $waktu, 'yi_score' => $row['yi'], 'ranking' => $row['ranking'],
                    ]);
                }
            }
            LogAktivitas::catat("Menyimpan hasil konsultasi {$pasien->nama}");
            return $k;
        });

        return redirect()->route('ahligizi.riwayat.show', $konsultasi)->with('status', 'Hasil konsultasi tersimpan.');
    }

    // Halaman cetak (butuh ?konsultasi= atau ?pasien_id=)
    public function print(Request $request, MooraService $moora, NutritionService $gizi)
    {
        if ($request->konsultasi) {
            $k = Konsultasi::with(['pasien.penyakit', 'ahliGizi', 'penyakit', 'hasilMenu.menu'])->findOrFail($request->konsultasi);
            $rekomendasi = $k->hasilMenu->groupBy('waktu_makan')->map(fn ($g) => $g->sortBy('ranking')->values());
            return view('ahligizi.konsultasi.print', ['konsultasi' => $k, 'rekomendasi' => $rekomendasi]);
        }
        $pasien = Pasien::with('penyakit')->findOrFail($request->pasien_id);
        return view('ahligizi.konsultasi.print', [
            'konsultasi' => null, 'pasien' => $pasien,
            'hitung' => $gizi->hitung($pasien),
            'rekomendasi' => $pasien->penyakit ? $moora->rekomendasi($pasien->penyakit->load('kriteria')) : [],
        ]);
    }
}
