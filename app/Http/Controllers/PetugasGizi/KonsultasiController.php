<?php
namespace App\Http\Controllers\PetugasGizi;

use App\Http\Controllers\Controller;
use App\Models\{Pasien, Penyakit, Konsultasi, KonsultasiMenu, Moora, Kriteria};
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
        return view('petugasgizi.konsultasi.index', [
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
     * bobotnya dikelola Kepala Gizi, sehingga sisi Kepala Gizi & Petugas Gizi selalu
     * memakai bobot yang sama.
     */
    private function pastikanPenyakit(Pasien $pasien): ?\App\Models\Penyakit
    {
        if ($pasien->penyakit) {
            return $pasien->penyakit;
        }
        return \App\Models\Penyakit::where('nama', 'Tanpa Penyakit Penyerta')->first();
    }

    /**
     * Bangun objek Pasien "efektif" yang merepresentasikan data hasil edit pada
     * langkah 1 (proses()) SELAMA konsultasi belum disimpan (store()).
     *
     * Data edit disimpan sementara di session (bukan langsung ditulis ke tabel
     * pasien), agar baris master pasien tidak ikut berubah kalau petugas gizi
     * membatalkan / meninggalkan konsultasi sebelum sampai ke langkah simpan.
     * Objek yang dikembalikan adalah KLON in-memory: perubahan padanya tidak
     * pernah otomatis tersimpan ke database kecuali dipanggil ->save()/->update()
     * secara eksplisit (yang hanya dilakukan di store()).
     */
    private function pasienEfektif(Pasien $pasien): Pasien
    {
        $pending = session("konsultasi_pending.{$pasien->getKey()}");
        if (! $pending) {
            return $pasien;
        }

        $efektif = clone $pasien;
        $efektif->berat_badan  = $pending['berat_badan'];
        $efektif->tinggi_badan = $pending['tinggi_badan'];
        $efektif->aktivitas    = $pending['aktivitas'];
        $efektif->id_penyakit = $pending['penyakit_id'] ?? null;
        $efektif->setRelation(
            'penyakit',
            $pending['penyakit_id'] ? \App\Models\Penyakit::find($pending['penyakit_id']) : null
        );

        return $efektif;
    }

    public function create(Request $request, NutritionService $gizi)
    {
        $pasien = Pasien::with('penyakit')->find($request->pasien_id);
        if (! $pasien) return redirect()->route('petugasgizi.konsultasi.index')
            ->with('status', 'Pilih pasien terlebih dahulu.');
        $pasien = $this->pasienEfektif($pasien);

        $hitung = $gizi->hitung($pasien);
        $penyakitPakai = $this->pastikanPenyakit($pasien);
        $bobot = $penyakitPakai
            ? $penyakitPakai->load('kriteria')->kriteria->mapWithKeys(fn ($k) => [$k->nama => (float) $k->pivot->bobot])
            : collect();

        $daftarPenyakit = \App\Models\Penyakit::where('aktif', true)->orderBy('nama')->get();

        return view('petugasgizi.konsultasi.create', compact('pasien', 'hitung', 'bobot', 'daftarPenyakit'));
    }

    // Simpan hasil edit data pasien lalu lanjut ke perhitungan MOORA
    public function proses(Request $request)
    {
        $data = $request->validate([
            'pasien_id'     => ['required', 'exists:pasien,no_erm'],
            'berat_badan'   => ['required', 'numeric', 'min:1', 'max:400'],
            'tinggi_badan'  => ['required', 'numeric', 'min:1', 'max:250'],
            'aktivitas'     => ['required', Rule::in(['istirahat', 'ringan', 'sedang', 'berat', 'sangat_berat'])],
            'penyakit_id'   => ['nullable', 'exists:penyakit_penyerta,id_penyakit'],
            // GDP: data klinis wajib per konsultasi, TIDAK dipakai NutritionService/MooraService
            'gdp'           => ['required', 'numeric', 'gt:0'],
        ]);

        $pasien = Pasien::findOrFail($data['pasien_id']);

        // Simpan sebagai perubahan TERTUNDA di session — belum ditulis ke tabel pasien.
        // Baru ditulis permanen di store(), setelah konsultasi benar-benar dikonfirmasi.
        session(["konsultasi_pending.{$pasien->getKey()}" => [
            'berat_badan'  => $data['berat_badan'],
            'tinggi_badan' => $data['tinggi_badan'],
            'aktivitas'    => $data['aktivitas'],
            'penyakit_id'  => $data['penyakit_id'] ?? null,
            'gdp'          => $data['gdp'],
        ]]);

        return redirect()->route('petugasgizi.konsultasi.hasil', ['pasien_id' => $pasien->getKey()]);
    }

    // Jalankan MOORA & tampilkan hasil (belum disimpan)
    public function hasil(Request $request, MooraService $moora, NutritionService $gizi)
    {
        $pasien = Pasien::with('penyakit')->findOrFail($request->pasien_id);
        $pasien = $this->pasienEfektif($pasien);
        $hitung = $gizi->hitung($pasien);
        $penyakitPakai = $this->pastikanPenyakit($pasien);
        $rekomendasi = $penyakitPakai
            ? $moora->rekomendasi($penyakitPakai->load('kriteria'), $hitung['kalori'])
            : [];
        $paket = MooraService::paketkan($rekomendasi);
        $detailMoora = $penyakitPakai ? $moora->detailPerWaktu($penyakitPakai, $hitung['kalori']) : [];

        return view('petugasgizi.konsultasi.hasil', compact('pasien', 'hitung', 'rekomendasi', 'paket', 'detailMoora'));
    }

    public function detailPerhitungan(Request $request, MooraService $moora, NutritionService $gizi)
    {
        $pasien = Pasien::with('penyakit')->findOrFail($request->pasien_id);
        $pasien = $this->pasienEfektif($pasien);
        $hitung = $gizi->hitung($pasien);
        $penyakitPakai = $this->pastikanPenyakit($pasien);
        $detailMoora = $penyakitPakai ? $moora->detailPerWaktu($penyakitPakai, $hitung['kalori']) : [];

        return view('petugasgizi.konsultasi.detail', compact('pasien', 'hitung', 'penyakitPakai', 'detailMoora'));
    }

    /** Halaman penyesuaian: catatan per waktu makan. */
    public function sesuaikan(Request $request, MooraService $moora, NutritionService $gizi)
    {
        $pasien = Pasien::with('penyakit')->findOrFail($request->pasien_id);
        $pasien = $this->pasienEfektif($pasien);
        $hitung = $gizi->hitung($pasien);
        $penyakitPakai = $this->pastikanPenyakit($pasien);
        $rekomendasi = $penyakitPakai
            ? $moora->rekomendasi($penyakitPakai->load('kriteria'), $hitung['kalori'])
            : [];
        $paket = MooraService::paketkan($rekomendasi);

        return view('petugasgizi.konsultasi.sesuaikan', compact('pasien', 'hitung', 'rekomendasi', 'paket'));
    }

    // Simpan hasil konsultasi + catatan
    public function store(Request $request, MooraService $moora, NutritionService $gizi)
    {
        $request->validate([
            'pasien_id'        => ['required', 'exists:pasien,no_erm'],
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
        $pending = session("konsultasi_pending.{$pasien->getKey()}");
        if (! $pending) {
            // GDP & data pasien lain wajib diisi lewat langkah 1 (proses()) lebih dulu.
            return redirect()->route('petugasgizi.konsultasi.create', ['pasien_id' => $pasien->getKey()])
                ->with('status', 'Isi data pasien (termasuk GDP) terlebih dahulu.');
        }
        $pasienEfektif = $this->pasienEfektif($pasien);

        $hitung = $gizi->hitung($pasienEfektif);
        $penyakitPakai = $this->pastikanPenyakit($pasienEfektif);
        $rekomendasi = $penyakitPakai ? $moora->rekomendasi($penyakitPakai->load('kriteria'), $hitung['kalori']) : [];
        $detailMoora = $penyakitPakai ? $moora->detailPerWaktu($penyakitPakai, $hitung['kalori']) : [];
        $kriteriaMap = Kriteria::pluck('id_kriteria', 'id_kriteria');   // kunci kriteria = kodenya

        $konsultasi = DB::transaction(function () use ($pasien, $pasienEfektif, $pending, $hitung, $rekomendasi, $detailMoora, $kriteriaMap, $request, $catatanWaktu) {
            // Baru DI SINI data pasien ditulis permanen — setelah konsultasi
            // benar-benar dikonfirmasi tersimpan, bukan sejak langkah 1 (proses()).
            if ($pending) {
                $pasien->update([
                    'berat_badan'  => $pending['berat_badan'],
                    'tinggi_badan' => $pending['tinggi_badan'],
                    'aktivitas'    => $pending['aktivitas'],
                    'id_penyakit' => $pending['penyakit_id'] ?? null,
                ]);
            }

            $k = Konsultasi::create([
                'no_erm' => $pasien->getKey(), 'nip' => Auth::id(), 'id_penyakit' => $pasienEfektif->id_penyakit,
                // Snapshot data fisik pasien saat konsultasi ini dibuat
                'snap_jenis_kelamin' => $pasienEfektif->jenis_kelamin, 'snap_tanggal_lahir' => $pasienEfektif->tanggal_lahir,
                'snap_berat_badan' => $pasienEfektif->berat_badan, 'snap_tinggi_badan' => $pasienEfektif->tinggi_badan,
                'snap_aktivitas' => $pasienEfektif->aktivitas,
                'gdp' => $pending['gdp'] ?? null,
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
                        'id_konsultasi' => $k->getKey(), 'id_menu' => $row['menu']->getKey(),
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
                            'id_konsultasi' => $k->getKey(),
                            'id_menu'       => $b['menu']->getKey(),
                            'id_kriteria'   => $kriteriaMap[$kk['kode']] ?? null,
                            'waktu_makan'   => $waktu,
                            'nilai'         => $sel['nilai'],
                            'normalisasi'   => $sel['norm'],
                            'terbobot'      => $sel['terbobot'],
                            // Bobot dan jenis kriteria yang dipakai SAAT konsultasi (riwayat tidak berubah bila bobot diubah kelak)
                            'snap_bobot'    => $kk['bobot'],
                            'snap_tipe'     => $kk['jenis'],
                            'created_at'    => $now,
                            'updated_at'    => $now,
                        ];
                    }
                }
            }
            if (! empty($mooraRows)) {
                // Kunci utama sendiri (PM-000001, dst.) untuk setiap baris detail perhitungan
                $kode = \App\Support\KodeUrut::berikut('perhitungan_moora', 'id_perhitungan_moora', 'PM-', 6, count($mooraRows));
                foreach ($mooraRows as $i => $baris) {
                    $mooraRows[$i] = ['id_perhitungan_moora' => $kode[$i]] + $baris;
                }
                Moora::insert($mooraRows);
            }

            return $k;
        });

        session()->forget("konsultasi_pending.{$pasien->getKey()}");

        return redirect()->route('petugasgizi.riwayat.show', $konsultasi)->with('status', 'Hasil konsultasi tersimpan.');
    }

    // Halaman cetak (butuh ?konsultasi= atau ?pasien_id=)
    public function print(Request $request, MooraService $moora, NutritionService $gizi)
    {
        if ($request->konsultasi) {
            $k = Konsultasi::with(['pasien.penyakit', 'petugasGizi', 'penyakit', 'hasilMenu.menu'])->findOrFail($request->konsultasi);
            $rekArr = $k->hasilMenu->groupBy('waktu_makan')
                ->map(fn ($g) => $g->sortBy('ranking')->values()
                    ->map(fn ($r) => ['menu' => $r->menu, 'yi' => $r->yi_score, 'ranking' => $r->ranking])->all())->all();
            $paket = MooraService::paketkan($rekArr);
            return view('petugasgizi.konsultasi.print', ['konsultasi' => $k, 'paket' => $paket]);
        }
        $pasien = Pasien::with('penyakit')->findOrFail($request->pasien_id);
        $pasien = $this->pasienEfektif($pasien);
        return view('petugasgizi.konsultasi.print', [
            'konsultasi' => null, 'pasien' => $pasien,
            'hitung' => $gizi->hitung($pasien),
            'paket' => $pasien->penyakit ? MooraService::paketkan($moora->rekomendasi($pasien->penyakit->load('kriteria'), $gizi->hitung($pasien)['kalori'])) : [],
        ]);
    }
}
