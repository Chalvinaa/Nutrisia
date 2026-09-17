<?php
namespace App\Http\Controllers\AhliGizi;

use App\Http\Controllers\Controller;
use App\Models\{Pasien, Penyakit, Konsultasi, KonsultasiMenu, LogAktivitas, Moora, Kriteria};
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
            'berat_badan'   => ['required', 'numeric', 'min:1', 'max:400'],
            'tinggi_badan'  => ['required', 'numeric', 'min:1', 'max:250'],
            'aktivitas'     => ['required', Rule::in(['istirahat', 'ringan', 'sedang', 'berat', 'sangat_berat'])],
            'penyakit_id'   => ['nullable', 'exists:penyakit,id'],
        ]);

        $pasien = Pasien::findOrFail($data['pasien_id']);
        $pasien->update([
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
        $paket = MooraService::paketkan($rekomendasi);
        $detailMoora = $penyakitPakai ? $moora->detailPerWaktu($penyakitPakai) : [];

        return view('ahligizi.konsultasi.hasil', compact('pasien', 'hitung', 'rekomendasi', 'paket', 'detailMoora'));
    }

    public function detailPerhitungan(Request $request, MooraService $moora, NutritionService $gizi)
    {
        $pasien = Pasien::with('penyakit')->findOrFail($request->pasien_id);
        $hitung = $gizi->hitung($pasien);
        $penyakitPakai = $this->pastikanPenyakit($pasien);
        $detailMoora = $penyakitPakai ? $moora->detailPerWaktu($penyakitPakai) : [];

        return view('ahligizi.konsultasi.detail', compact('pasien', 'hitung', 'penyakitPakai', 'detailMoora'));
    }

    /** Halaman penyesuaian: catatan per waktu makan. */
    public function sesuaikan(Request $request, MooraService $moora, NutritionService $gizi)
    {
        $pasien = Pasien::with('penyakit')->findOrFail($request->pasien_id);
        $hitung = $gizi->hitung($pasien);
        $penyakitPakai = $this->pastikanPenyakit($pasien);
        $rekomendasi = $penyakitPakai
            ? $moora->rekomendasi($penyakitPakai->load('kriteria'))
            : [];
        $paket = MooraService::paketkan($rekomendasi);

        return view('ahligizi.konsultasi.sesuaikan', compact('pasien', 'hitung', 'rekomendasi', 'paket'));
    }

    // Simpan hasil konsultasi + catatan
    public function store(Request $request, MooraService $moora, NutritionService $gizi)
    {
        $request->validate([
            'pasien_id'        => ['required', 'exists:pasien,id'],
            'catatan'          => ['nullable', 'string'],
            'catatan_paket'    => ['nullable', 'array'],
            'catatan_paket.*'  => ['nullable', 'string'],
        ]);

        // Hanya simpan catatan per paket yang benar-benar diisi (disimpan di kolom catatan_waktu, dikunci nomor paket).
        $catatanWaktu = collect($request->input('catatan_paket', []))
            ->map(fn ($v) => trim((string) $v))
            ->filter(fn ($v) => $v !== '')
            ->all();
        $pasien = Pasien::with('penyakit')->findOrFail($request->pasien_id);
        $hitung = $gizi->hitung($pasien);
        $penyakitPakai = $this->pastikanPenyakit($pasien);
        $rekomendasi = $penyakitPakai ? $moora->rekomendasi($penyakitPakai->load('kriteria')) : [];
        $detailMoora = $penyakitPakai ? $moora->detailPerWaktu($penyakitPakai) : [];
        $kriteriaMap = Kriteria::pluck('id', 'kode');

        $konsultasi = DB::transaction(function () use ($pasien, $hitung, $rekomendasi, $detailMoora, $kriteriaMap, $request, $catatanWaktu) {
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
                'catatan_waktu' => $catatanWaktu ?: null,
            ]);
            foreach ($rekomendasi as $waktu => $hasil) {
                foreach ($hasil as $row) {
                    KonsultasiMenu::create([
                        'konsultasi_id' => $k->id, 'menu_id' => $row['menu']->id,
                        'waktu_makan' => $waktu, 'yi_score' => $row['yi'], 'ranking' => $row['ranking'],
                    ]);
                }
            }
            // Simpan detail perhitungan MOORA (per menu x kriteria x waktu makan)
            $now = now();
            $mooraRows = [];
            foreach ($detailMoora as $waktu => $d) {
                foreach ($d['baris'] as $b) {
                    foreach ($d['kriteria'] as $kk) {
                        $sel = $b['sel'][$kk['kode']];
                        $mooraRows[] = [
                            'konsultasi_id' => $k->id,
                            'menu_id'       => $b['menu']->id,
                            'kriteria_id'   => $kriteriaMap[$kk['kode']] ?? null,
                            'waktu_makan'   => $waktu,
                            'nilai'         => $sel['nilai'],
                            'normalisasi'   => $sel['norm'],
                            'terbobot'      => $sel['terbobot'],
                            'created_at'    => $now,
                            'updated_at'    => $now,
                        ];
                    }
                }
            }
            if (! empty($mooraRows)) {
                Moora::insert($mooraRows);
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
            $rekArr = $k->hasilMenu->groupBy('waktu_makan')
                ->map(fn ($g) => $g->sortBy('ranking')->values()
                    ->map(fn ($r) => ['menu' => $r->menu, 'yi' => $r->yi_score, 'ranking' => $r->ranking])->all())->all();
            $paket = MooraService::paketkan($rekArr);
            return view('ahligizi.konsultasi.print', ['konsultasi' => $k, 'paket' => $paket]);
        }
        $pasien = Pasien::with('penyakit')->findOrFail($request->pasien_id);
        return view('ahligizi.konsultasi.print', [
            'konsultasi' => null, 'pasien' => $pasien,
            'hitung' => $gizi->hitung($pasien),
            'paket' => $pasien->penyakit ? MooraService::paketkan($moora->rekomendasi($pasien->penyakit->load('kriteria'))) : [],
        ]);
    }
}
