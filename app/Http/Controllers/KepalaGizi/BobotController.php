<?php
namespace App\Http\Controllers\KepalaGizi;

use App\Http\Controllers\Controller;
use App\Models\{Kriteria, Penyakit};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BobotController extends Controller
{
    public function index()
    {
        return view('kepalagizi.bobot.index', [
            'kriteriaDb' => Kriteria::orderBy('urutan')->get(),
            'setsDb'     => Penyakit::with('kriteria')->has('kriteria')->orderBy('nama')->get(),
        ]);
    }

    public function create()
    {
        return view('kepalagizi.bobot.create', [
            'kriteriaDb'   => Kriteria::orderBy('urutan')->get(),
            'penyakitOpsi' => Penyakit::withCount('kriteria')->orderBy('nama')->get(),
            'penyakit'     => null,
        ]);
    }

    public function edit(Penyakit $penyakit)
    {
        $penyakit->load('kriteria');

        $maxBobot = (float) $penyakit->kriteria->max(fn ($k) => (float) $k->pivot->bobot);
        if ($maxBobot <= 0) { $maxBobot = 1; }

        return view('kepalagizi.bobot.edit', [
            'kriteriaDb'     => Kriteria::orderBy('urutan')->get(),
            'penyakitOpsi'   => Penyakit::orderBy('nama')->get(),
            'penyakit'       => $penyakit,
            'kepentinganNow' => $penyakit->kriteria->mapWithKeys(function ($k) use ($maxBobot) {
                $kp = $k->pivot->kepentingan;
                if ($kp === null || (int) $kp < 1) {
                    // Data lama belum punya nilai kepentingan: turunkan dari bobot (skala 1-10)
                    $kp = max(1, min(10, (int) round(((float) $k->pivot->bobot) / $maxBobot * 10)));
                }
                return [$k->getKey() => (int) $kp];
            }),
            'tipeNow'        => $penyakit->kriteria->mapWithKeys(fn ($k) => [$k->getKey() => $k->pivot->tipe ?? $k->tipe]),
        ]);
    }

    public function store(Request $request)
    {
        // Satu penyakit hanya boleh punya satu set bobot
        $sudahAda = Penyakit::where('id_penyakit', $request->penyakit_id)->has('kriteria')->exists();
        if ($sudahAda) {
            return back()->withErrors([
                'penyakit_id' => 'Penyakit tersebut sudah memiliki set bobot. Gunakan menu Edit untuk mengubahnya.',
            ])->withInput();
        }
        return $this->simpan($request);
    }

    public function update(Request $request, Penyakit $penyakit) { return $this->simpan($request, $penyakit); }

    private function simpan(Request $request, ?Penyakit $penyakit = null)
    {
        // Mode ubah: penyakit ditentukan oleh alamat halaman, isian form diabaikan
        if ($penyakit) {
            $request->merge(['penyakit_id' => $penyakit->getKey()]);
        }

        $data = $request->validate([
            'penyakit_id'   => ['required', 'exists:penyakit_penyerta,id_penyakit'],
            'kepentingan'   => ['required', 'array'],
            'kepentingan.*' => ['required', 'integer', 'min:1', 'max:10'],
            'tipe'          => ['required', 'array'],
            'tipe.*'        => ['required', Rule::in(['cost', 'benefit'])],
        ], [
            'kepentingan.*.required' => 'Tingkat kepentingan tiap kriteria wajib diisi.',
            'kepentingan.*.integer'  => 'Tingkat kepentingan harus berupa angka 1-10.',
            'kepentingan.*.min'      => 'Tingkat kepentingan minimal 1.',
            'kepentingan.*.max'      => 'Tingkat kepentingan maksimal 10.',
            'tipe.*.in'              => 'Jenis kriteria harus Cost atau Benefit.',
        ]);

        // Minimal satu kriteria benefit, agar Yi tidak selalu negatif murni
        if (! in_array('benefit', $data['tipe'], true)) {
            return back()
                ->withErrors(['tipe' => 'Minimal satu kriteria harus berjenis Benefit.'])
                ->withInput();
        }

        // Normalisasi: bobot = nilai kepentingan / total seluruh kepentingan (total bobot = 1)
        $total = array_sum($data['kepentingan']);
        if ($total <= 0) {
            return back()
                ->withErrors(['kepentingan' => 'Total tingkat kepentingan harus lebih dari 0.'])
                ->withInput();
        }

        $penyakit ??= Penyakit::findOrFail($data['penyakit_id']);

        // Bobot 2 desimal dengan metode sisa terbesar (largest remainder),
        // agar tiap bobot punya 2 angka di belakang koma dan totalnya tepat 1,00.
        $sen      = [];   // bobot dalam satuan "sen" (0–100)
        $sisaPcn  = [];   // sisa pecahan tiap kriteria, untuk membagi sen sisa
        $totalSen = 0;
        foreach ($data['kepentingan'] as $kriteriaId => $nilai) {
            $mentah = ($nilai / $total) * 100;
            $bulat  = (int) floor($mentah);
            $sen[$kriteriaId]     = $bulat;
            $sisaPcn[$kriteriaId] = $mentah - $bulat;
            $totalSen += $bulat;
        }
        $sisa = (int) round(100 - $totalSen);   // sen yang belum terbagi (0..jumlah kriteria)
        arsort($sisaPcn);                        // sisa pecahan terbesar diprioritaskan
        foreach (array_keys($sisaPcn) as $kriteriaId) {
            if ($sisa <= 0) break;
            $sen[$kriteriaId] += 1;
            $sisa--;
        }

        $sync = [];
        foreach ($data['kepentingan'] as $kriteriaId => $nilai) {
            $sync[$kriteriaId] = [
                'kepentingan' => (int) $nilai,
                'bobot'       => $sen[$kriteriaId] / 100,   // 2 desimal, total = 1,00
                'tipe'        => $data['tipe'][$kriteriaId] ?? 'cost',
            ];
        }
        $penyakit->setBobot($sync);


        return redirect()->route('kepalagizi.bobot.index')
            ->with('status', "Bobot kriteria {$penyakit->nama} berhasil dihitung & disimpan.");
    }
}
